<?php
// The whole trip of jobs and clients against the real database, with made-up rows that it
// deletes at the end. Run it by hand:
//   C:/xampp/php/php.exe tests/jobs.php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/visitor.php';

const URL = 'http://127.0.0.1:8097';
const PASSWORD = 'only for this test';

function check(string $what, bool $ok): void
{
    echo $ok ? '  OK    ' : '  FAIL  ', $what, PHP_EOL;
    if (!$ok) {
        exit(1);
    }
}

// The real database, but with another password for the panel and no email
$folder = sys_get_temp_dir() . '/aegis-' . bin2hex(random_bytes(4));
mkdir($folder);
file_put_contents("$folder/config.php", '<?php return [\'mail\' => null] + require ' . var_export(configFile('config.php'), true) . ';');
file_put_contents("$folder/panel.php", "<?php return ['password_hash' => '" . password_hash(PASSWORD, PASSWORD_BCRYPT) . "'];");
putenv("APP_CONFIG=$folder/config.php");

// Every made-up row carries this mark, and only those are deleted
$mark = 'TEST ' . bin2hex(random_bytes(4));
register_shutdown_function(function () use ($folder, $mark) {
    $db = Database::connection();
    $db->prepare('DELETE j FROM jobs j JOIN clients c ON c.id = j.client_id WHERE c.company LIKE ?')->execute(["$mark%"]);
    $db->prepare('DELETE FROM clients WHERE company LIKE ?')->execute(["$mark%"]);
    $db->prepare('DELETE FROM contact_requests WHERE company LIKE ?')->execute(["$mark%"]);
    array_map('unlink', glob("$folder/*"));
    rmdir($folder);
});

$null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:8097', '-t', dirname(__DIR__) . '/public'], [1 => $null, 2 => $null], $pipes);
register_shutdown_function(fn () => proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8097); $i++) {
    usleep(100_000);
}

$db = Database::connection();
$value = function (string $sql, array $values = []) use ($db): mixed {
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement->fetchColumn();
};
$clients = fn () => (int) $value('SELECT COUNT(*) FROM clients WHERE company LIKE ?', ["$mark%"]);
$jobs = fn () => (int) $value('SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id = j.client_id WHERE c.company LIKE ?', ["$mark%"]);
$numberIn = fn (string $location) => (int) (preg_match('/id=(\d+)/', $location, $found) ? $found[1] : 0);

$owner = new Visitor();
$owner->get('/panel/login')->post('/panel/login', ['password' => PASSWORD]);
check('the owner gets in', $owner->location === '/panel/summary');

echo 'Clients', PHP_EOL;
$client = ['company' => "$mark <b>Fibre</b> D'Águila", 'contact_name' => 'Example Person', 'phone' => '', 'email' => ''];
$owner->get('/panel/clients/new')->post('/panel/clients/new', ['company' => ''] + $client);
check('without a company it is not saved, and what was typed stays', $owner->status === 422 && str_contains($owner->html, 'Example Person') && $clients() === 0);
$owner->post('/panel/clients/new', $client, 'made-up');
check('without a valid token it is not saved', $owner->status === 403 && $clients() === 0);
$owner->get('/panel/clients/new')->post('/panel/clients/new', $client);
$clientId = $numberIn($owner->location);
check('it is created, with NULL in what was empty', $clients() === 1 && $value('SELECT phone FROM clients WHERE id = ?', [$clientId]) === null);
$owner->get("/panel/client/edit?id=$clientId")->post('/panel/client/edit', ['id' => $clientId, 'phone' => '+44 7700 900123'] + $client);
check('it is changed', $value('SELECT phone FROM clients WHERE id = ?', [$clientId]) === '+44 7700 900123');
check('its page and the list show its HTML as text', !str_contains($owner->get("/panel/client?id=$clientId")->html, '<b>Fibre') && str_contains($owner->get('/panel/clients')->html, e($client['company'])));

echo 'Jobs', PHP_EOL;
$job = ['client_id' => $clientId, 'title' => "$mark 50% duct_run", 'service' => 'ducts', 'area' => 'Example Town',
    'starts_on' => '2027-03-01', 'ends_on' => '2027-03-05', 'status' => 'planned', 'phases' => ['survey', 'trr'], 'phase' => 'trr'];
$owner->get('/panel/jobs/new')->post('/panel/jobs/new', ['ends_on' => '2027-02-01'] + $job);
check('an end before the start is not saved', $owner->status === 422 && $jobs() === 0);
$owner->post('/panel/jobs/new', $job);
$jobId = $numberIn($owner->location);
check('it is created with its phases', $jobs() === 1 && (new Job())->phases($jobId) === ['survey', 'trr']);
$owner->get("/panel/job/edit?id=$jobId")->post('/panel/job/edit', ['id' => $jobId, 'status' => 'in_progress', 'phases' => ['a55'], 'phase' => 'a55'] + $job);
check('it is changed, and so are its phases', (new Job())->phases($jobId) === ['a55'] && (new Job())->find($jobId)['status'] === 'in_progress');

echo 'Notes', PHP_EOL;
$owner->get("/panel/job?id=$jobId")->post('/panel/job/note', ['id' => $jobId, 'note' => '   ']);
check('an empty note is not saved', $owner->status === 422);
$owner->post('/panel/job/note', ['id' => $jobId, 'note' => "Line <i>one</i>\r\nLine two"]);
$notes = (new JobNote())->ofJob($jobId);
check('a note is added', count($notes) === 1 && $notes[0]['body'] === "Line <i>one</i>\nLine two");
$noteId = $notes[0]['id'];
$owner->get("/panel/job/note/delete?id=$noteId");
check('asking to delete it deletes nothing', count((new JobNote())->ofJob($jobId)) === 1);
$owner->post('/panel/job/note/delete', ['id' => $noteId]);
check('confirming deletes it', (new JobNote())->ofJob($jobId) === []);

echo 'List', PHP_EOL;
$list = fn (array $query) => str_contains($owner->get('/panel/jobs?' . http_build_query($query))->html, "panel/job?id=$jobId\"");
check('search by title, client and area', $list(['q' => "$mark 50% duct_run"]) && $list(['q' => "$mark <b>"]) && $list(['q' => 'Example Town']));
check('_ and % only find themselves', !$list(['q' => "$mark 50_ duct"]) && !$list(['q' => "$mark 5% duct_run"]));
check('the filters', $list(['q' => $mark, 'status' => 'in_progress', 'phase' => 'a55', 'service' => 'ducts']) && !$list(['q' => $mark, 'status' => 'done']) && !$list(['q' => $mark, 'phase' => 'trr']));
foreach (JobFilters::ORDERS as $order) {
    check("order by $order", $list(['q' => $mark, 'order' => $order]) && $owner->status === 200);
}
check('odd addresses do not break it', $owner->get('/panel/jobs?q[]=x&order=1&p=999999999&status[]=a')->status === 200);
for ($i = 1; $i <= 20; $i++) {
    (new Job())->create(['client_id' => (string) $clientId, 'title' => "$mark job $i", 'service' => 'cabling', 'area' => '', 'starts_on' => '', 'ends_on' => '', 'status' => 'planned', 'phase' => '', 'phases' => []]);
}
$first = $owner->get('/panel/jobs?q=' . urlencode($mark))->html;
check('pages of 20, keeping the search', substr_count($first, 'class="inbox__row"') === 20 && str_contains($first, 'p=2') && substr_count($owner->get('/panel/jobs?p=2&q=' . urlencode($mark))->html, 'class="inbox__row"') === 1);

echo 'Deleting', PHP_EOL;
$owner->get("/panel/client/delete?id=$clientId")->post('/panel/client/delete', ['id' => $clientId]);
check('a client with jobs is not deleted', $clients() === 1 && str_contains($owner->get("/panel/client?id=$clientId")->html, 'cannot be deleted'));
(new JobNote())->add($jobId, 'Goes with its job');
$owner->get("/panel/job/delete?id=$jobId");
check('asking to delete a job deletes nothing', $jobs() === 21);
$owner->post('/panel/job/delete', ['id' => $jobId], 'made-up');
check('nor does a wrong token', $jobs() === 21);
$owner->get("/panel/job/delete?id=$jobId")->post('/panel/job/delete', ['id' => $jobId]);
check('confirming deletes it with its phases and notes', $jobs() === 20 && (new Job())->phases($jobId) === [] && (new JobNote())->ofJob($jobId) === []);

echo 'Turning a message into a job', PHP_EOL;
$send = function (string $company) use ($db): int {
    return (new ContactRequest())->save(['company' => $company, 'name' => 'Example Sender', 'phone' => '+44 7700 900123',
        'email' => 'sender@example.com', 'service' => 'installs', 'message' => ''], 'en');
};
$messageId = $send("$mark Sender");
$owner->get("/panel/message/convert?id=$messageId");
check('the form comes filled in from the message', str_contains($owner->html, 'sender@example.com') && str_contains($owner->html, 'Example Sender'));
$convert = ['id' => $messageId, 'client_mode' => 'new', 'company' => "$mark Sender", 'contact_name' => 'Example Sender', 'phone' => '+44 7700 900123',
    'email' => 'sender@example.com', 'title' => '', 'service' => 'installs', 'status' => 'planned'];
$before = $clients();
$owner->post('/panel/message/convert', $convert);
check('with something wrong, neither the client nor the job is saved', $owner->status === 422 && $clients() === $before && (new Job())->idFromMessage($messageId) === null);
$owner->post('/panel/message/convert', ['title' => "$mark from message"] + $convert);
$made = $numberIn($owner->location);
check('both are saved', $clients() === $before + 1 && (new Job())->idFromMessage($messageId) === $made);
$owner->post('/panel/message/convert', ['title' => "$mark from message"] + $convert);
check('sending it again leads to the same job', $numberIn($owner->location) === $made && $clients() === $before + 1);
check('the message links to it', str_contains($owner->get("/panel/message?id=$messageId")->html, "panel/job?id=$made\""));
$second = $send("$mark Second");
$count = $clients();
$owner->get("/panel/message/convert?id=$second")->post('/panel/message/convert', ['client_id' => $clientId, 'id' => $second, 'title' => "$mark second"] + $convert);
check('a client chosen but not marked makes nothing', $owner->status === 422 && $clients() === $count && (new Job())->idFromMessage($second) === null);
$owner->get("/panel/message/convert?id=$second")->post('/panel/message/convert', ['id' => $second, 'client_mode' => 'existing', 'client_id' => $clientId, 'title' => "$mark second", 'service' => 'ducts', 'status' => 'planned']);
check('with a client that exists, no other is made', $clients() === $before + 1 && (new Job())->find($numberIn($owner->location))['client_id'] === $clientId);
$again = ConvertMessage::run($messageId, $clientId, [], ['title' => 'x']);
check('the service does not convert twice either', $again === [$made, false]);
(new ContactRequest())->delete($messageId);
check('deleting the message leaves its job, without it', (new Job())->find($made)['message_id'] === null);

echo 'Without a session', PHP_EOL;
$stranger = new Visitor();
$stranger->get('/es')->post('/panel/job/delete', ['id' => $made]);
check('nothing is deleted', $stranger->location === '/panel/login' && (new Job())->find($made) !== null);

echo PHP_EOL, 'Everything is fine. The test rows are being deleted.', PHP_EOL;
