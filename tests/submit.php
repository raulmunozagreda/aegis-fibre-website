<?php
// The whole trip against the real database: sends a made-up message through the form and
// manages it in the panel until it is deleted, so it leaves nothing behind.
// Needs MySQL and config/config.php, so tests/run.php does not run it. Run it by hand:
//   C:/xampp/php/php.exe tests/submit.php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

const URL = 'http://127.0.0.1:8098';
const PASSWORD = 'only for this test';

function check(string $what, bool $ok): void
{
    echo $ok ? '  OK    ' : '  FAIL  ', $what, PHP_EOL;
    if (!$ok) {
        exit(1);
    }
}

// The real database, but with another password for the panel: nobody has to know the real one
$folder = sys_get_temp_dir() . '/aegis-' . bin2hex(random_bytes(4));
mkdir($folder);
// The mail goes to a port of this computer that only counts who knocks: nothing can be sent
$mailbox = stream_socket_server('tcp://127.0.0.1:0');
$mail = ['host' => '127.0.0.1', 'port' => (int) substr(strrchr(stream_socket_get_name($mailbox, false), ':'), 1),
    'user' => 'web@example.com', 'password' => 'made up', 'timeout' => 1];
file_put_contents("$folder/config.php", '<?php return [\'mail\' => ' . var_export($mail, true) . '] + require '
    . var_export(configFile('config.php'), true) . ';');
// How many notices have been tried since the last time it was asked
$notices = function () use ($mailbox): int {
    for ($count = 0; @stream_socket_accept($mailbox, 0) !== false; $count++) {
    }
    return $count;
};
file_put_contents("$folder/panel.php", "<?php return ['password_hash' => '" . password_hash(PASSWORD, PASSWORD_BCRYPT) . "'];");
putenv("APP_CONFIG=$folder/config.php");
register_shutdown_function(function () use ($folder) {
    array_map('unlink', glob("$folder/*"));
    rmdir($folder);
});

try {
    $db = Database::connection();
} catch (Throwable $error) {
    echo 'Cannot connect to the database: ', $error->getMessage(), PHP_EOL;
    exit(1);
}

$null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:8098', '-t', dirname(__DIR__) . '/public'], [1 => $null, 2 => $null], $pipes);
register_shutdown_function(fn () => proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8098); $i++) {
    usleep(100_000);
}

// A browser: keeps its cookies and the last token it has seen.
final class Visitor
{
    public int $status;
    public string $location;
    public string $html;
    private string $token = '';
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    }

    public function get(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    public function post(string $path, array $data, ?string $token = null): self
    {
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($data + ['csrf' => $token ?? $this->token]));
        return $this->send($path);
    }

    private function send(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_URL, URL . $path);
        $this->html = (string) curl_exec($this->curl);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->location = str_replace(URL, '', (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL));
        if (preg_match('/name="csrf" value="(\w+)"/', $this->html, $found)) {
            $this->token = $found[1];
        }
        return $this;
    }

    public function sessionId(): string
    {
        return implode(' ', curl_getinfo($this->curl, CURLINFO_COOKIELIST));
    }
}

// Accents, quotes and HTML on purpose: they are what breaks when something is badly set up
$name = "TEST D'Águila " . bin2hex(random_bytes(4));
$form = ['company' => '<b>Example</b> Fibre Ltd', 'name' => $name, 'phone' => '+44 7700 900123', 'email' => 'a?bcc=b@example.com', 'service' => 'several', 'message' => "Línea 1\nLínea 2 😀", 'privacy' => '1'];
$find = $db->prepare('SELECT * FROM contact_requests WHERE name = ?');
$read = function () use ($find, $name): array {
    $find->execute([$name]);
    return $find->fetchAll();
};

// Messages sent by hand from this computer in the last hour would count for the limit
try {
    (new FormAttempt())->deleteFrom('127.0.0.1');
} catch (PDOException) {
    // The table is missing. It is reported at the end, under Limits
}

echo 'Form', PHP_EOL;
$visitor = new Visitor();
$visitor->get('/es')->post('/es/contacto', $form);
check('the form leads to the thank-you page', [$visitor->status, $visitor->location] === [303, '/es/gracias']);
$rows = $read();
check('there is exactly one row', count($rows) === 1);
check('one notice is tried, and its failure does not show', $notices() === 1);
$visitor->get('/es/gracias');
check('reloading the thank-you page tries no other', $notices() === 0);
$row = $rows[0];
$id = $row['id'];
check('every field is the one sent', array_intersect_key($row, $form) === array_intersect_key($form, $row));
check('status is new and language is es', [$row['status'], $row['language']] === ['new', 'es']);
check('both dates are from just now, in UTC', abs(time() - strtotime($row['created_at'] . ' UTC')) < 60 && $row['privacy_accepted_at'] === $row['created_at']);

echo 'Login', PHP_EOL;
$owner = new Visitor();
$owner->get('/es/panel/entrar');
$before = $owner->sessionId();
$owner->post('/es/panel/entrar', ['password' => 'wrong']);
check('a wrong password does not get in', $owner->status === 422 && $owner->get('/es/panel')->location === '/es/panel/entrar');
$owner->get('/es/panel/entrar')->post('/es/panel/entrar', ['password' => PASSWORD]);
check('the right one does', [$owner->status, $owner->location] === [303, '/es/panel']);
check('the session number changes', $owner->sessionId() !== $before);
check('the wrong attempts are forgotten', (int) $db->query("SELECT COUNT(*) FROM login_attempts WHERE ip = '127.0.0.1'")->fetchColumn() === 0);

echo 'Link of the notice', PHP_EOL;
$reader = new Visitor();
check('without a session it leads to the login', $reader->get("/panel/message?id=$id")->location === "/panel/login?id=$id");
$reader->get("/panel/login?id=$id")->post("/panel/login?id=$id", ['password' => 'wrong']);
check('after a wrong password it is still remembered', str_contains($reader->html, "/panel/login?id=$id"));
$reader->post("/panel/login?id=$id", ['password' => PASSWORD], 'expired');
check('and after an expired page', $reader->status === 403 && str_contains($reader->html, "/panel/login?id=$id"));
check('the right password leads to the message', $reader->post("/panel/login?id=$id", ['password' => PASSWORD])->location === "/panel/message?id=$id");
check('a deleted one leads to the list', $reader->get('/panel/message?id=999999999')->location === '/panel');

echo 'Panel', PHP_EOL;
$owner->get('/es/panel');
check('the list shows it, with its HTML as text', $owner->status === 200 && str_contains($owner->html, e($name)) && str_contains($owner->html, e($form['company'])) && !str_contains($owner->html, '<b>Example'));
check('filtering by another status hides it', !str_contains($owner->get('/es/panel?status=closed')->html, e($name)));
check('odd addresses do not break it', $owner->get('/es/panel?status[]=x&p=-9')->status === 200 && $owner->get('/es/panel?p=999999999')->status === 200);
check('a message that does not exist leads to the list', $owner->get('/es/panel/mensaje?id=999999999')->location === '/es/panel' && $owner->get('/es/panel/mensaje?id[]=1')->location === '/es/panel');
$owner->get("/es/panel/mensaje?id=$id");
check('the message shows everything', $owner->status === 200 && str_contains($owner->html, e($form['message'])) && str_contains($owner->html, 'tel:+447700900123') && str_contains($owner->html, 'mailto:a%3Fbcc%3Db@example.com'));

$owner->post('/es/panel/estado', ['id' => $id, 'status' => 'closed'], 'made-up');
check('without a valid token the status does not change', $read()[0]['status'] === 'new');
$owner->post('/es/panel/estado', ['id' => $id, 'status' => 'nope']);
check('a made-up status is ignored', $read()[0]['status'] === 'new');
$owner->post('/es/panel/estado', ['id' => $id, 'status' => 'contacted']);
check('the status is saved', $read()[0]['status'] === 'contacted' && str_contains($owner->get("/es/panel/mensaje?id=$id")->html, 'Estado guardado'));

$owner->get("/es/panel/borrar?id=$id");
check('opening the delete page deletes nothing', $owner->status === 200 && count($read()) === 1);
$owner->post('/es/panel/borrar', ['id' => $id], 'made-up');
check('without a valid token it is not deleted', count($read()) === 1);

$stranger = new Visitor();
$stranger->get('/es')->post('/es/panel/borrar', ['id' => $id]);
check('without logging in it is not deleted', $stranger->location === '/es/panel/entrar' && count($read()) === 1);

$owner->get("/es/panel/borrar?id=$id")->post('/es/panel/borrar', ['id' => $id]);
check('confirming deletes it', $owner->location === '/es/panel' && count($read()) === 0);

$owner->get('/es/panel')->post('/es/panel/salir', []);
check('after logging out the panel is closed', $owner->get('/es/panel')->location === '/es/panel/entrar');

echo 'Limits', PHP_EOL;
$guesser = new Visitor();
$guesser->get('/panel/login');
for ($i = 1; $i <= 5; $i++) {
    $guesser->post('/panel/login', ['password' => "guess $i"]);
}
check('the fifth wrong password still answers', $guesser->status === 422);
$guesser->post('/panel/login', ['password' => PASSWORD]);
check('after five, not even the right one gets in', $guesser->status === 429 && $guesser->get('/panel')->location === '/panel/login');
check('insisting does not make the wait longer', (int) $db->query("SELECT COUNT(*) FROM login_attempts WHERE ip = '127.0.0.1'")->fetchColumn() === 5);
$tryAfter = function (array $minutesAgo) use ($db, $guesser): int {
    (new LoginAttempt())->deleteFrom('127.0.0.1');
    foreach ($minutesAgo as $minutes) {
        $db->exec("INSERT INTO login_attempts (ip, created_at) VALUES ('127.0.0.1', NOW() - INTERVAL $minutes MINUTE)");
    }
    return $guesser->get('/panel/login')->post('/panel/login', ['password' => 'wrong'])->status;
};
check('the block lasts 15 minutes from the last attempt', $tryAfter([27, 26, 25, 24, 14]) === 429);
check('and then it ends', $tryAfter([27, 26, 25, 24, 16]) === 422);
(new LoginAttempt())->deleteFrom('127.0.0.1');

try {
    (new FormAttempt())->deleteFrom('127.0.0.1');
} catch (PDOException) {
    check('the table of the form limit exists (run sql/004-form-limit.sql)', false);
}
$sendAfter = function (int $sent, int $minutesAgo) use ($db, $form): int {
    (new FormAttempt())->deleteFrom('127.0.0.1');
    for ($i = 0; $i < $sent; $i++) {
        $db->exec("INSERT INTO form_attempts (ip, created_at) VALUES ('127.0.0.1', NOW() - INTERVAL $minutesAgo MINUTE)");
    }
    $sender = new Visitor();
    return $sender->get('/es')->post('/es/contacto', $form)->status;
};
$deleteMessage = $db->prepare('DELETE FROM contact_requests WHERE name = ?');
$notices();
check('the sixth message in an hour is not stored', $sendAfter(5, 1) === 429 && count($read()) === 0);
check('and no notice is tried for it', $notices() === 0);
check('the fifth one is', $sendAfter(4, 1) === 303 && count($read()) === 1);
$deleteMessage->execute([$name]);
check('after an hour it can be sent again', $sendAfter(5, 61) === 303 && count($read()) === 1);
$deleteMessage->execute([$name]);
(new FormAttempt())->deleteFrom('127.0.0.1');

// On the user's computer the site has its own database user. A host usually has a single one
if (str_starts_with($db->query('SELECT CURRENT_USER()')->fetchColumn(), 'aegis_web@')) {
    try {
        $db->exec("UPDATE contact_requests SET company = 'x' WHERE id = 0");
        check('the site cannot rewrite messages', false);
    } catch (PDOException $error) {
        check('the site cannot rewrite messages', in_array($error->errorInfo[1], [1142, 1143], true));
    }
}

echo PHP_EOL, 'Everything is fine, and the test message has been deleted.', PHP_EOL;
