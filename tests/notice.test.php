<?php
// The notice of a new message: its settings, its text and what it logs. Nothing leaves this
// computer: the sending goes to the pretend server of mail.test.php. Every value is made up.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once __DIR__ . '/mail.test.php';

const NOTICE_MAIL = ['host' => 'smtp.example.com', 'port' => 587, 'user' => MAIL_FROM, 'password' => MAIL_PASSWORD];

function builtNotice(string $company = 'Example Ñandú Ltd'): array
{
    $message = Notice::message(MAIL_FROM, MAIL_TO, 'https://example.com/panel/message?id=7', $company,
        'Cabling', new DateTimeImmutable('2026-07-01 14:05:00 UTC'));
    return mailParts($message);
}

// [header lines, decoded body] of a message
function mailParts(string $message): array
{
    [$head, $body] = explode("\r\n\r\n", $message, 2);
    return [explode("\r\n", $head), base64_decode($body, true)];
}

// Runs Notice::send() with made-up settings. Returns what was written to the log.
function sendNotice(?array $mail): string
{
    $folder = sys_get_temp_dir() . '/notice-test-' . bin2hex(random_bytes(6));
    mkdir($folder);
    file_put_contents("$folder/config.php", '<?php return ' . var_export($mail === null ? [] : ['mail' => $mail], true) . ';');
    $before = [getenv('APP_CONFIG'), ini_set('error_log', "$folder/log")];
    putenv("APP_CONFIG=$folder/config.php");
    lang('es');
    try {
        Notice::send(7, 'Company Person Typed', 'several');
        same('es', lang(), 'the language of the visitor is kept:');
        return is_file("$folder/log") ? file_get_contents("$folder/log") : '';
    } finally {
        lang('en');
        putenv($before[0] === false ? 'APP_CONFIG' : "APP_CONFIG={$before[0]}");
        ini_set('error_log', (string) $before[1]);
        array_map('unlink', glob("$folder/*"));
        rmdir($folder);
    }
}

return [
    'R5: without complete mail settings there is nothing to send with' => function () {
        same(NOTICE_MAIL, Notice::settings(['mail' => NOTICE_MAIL]));
        same(null, Notice::settings([]));
        foreach (['host', 'port', 'user', 'password'] as $key) {
            same(null, Notice::settings(['mail' => [$key => ''] + NOTICE_MAIL]), $key);
        }
        same('', sendNotice(null), 'and nothing is logged:');
    },
    'R5: the example has every mail key and no real value' => function () {
        $mail = (require dirname(__DIR__) . '/config/config.example.php')['mail'];
        same(['host', 'port', 'security', 'user', 'password', 'cafile', 'timeout'], array_keys($mail));
        same([587, ''], [$mail['port'], $mail['password']]);
        same(true, str_ends_with($mail['host'], 'example.com') && str_ends_with($mail['user'], '@example.com'));
    },
    'R2: the email has the link first, then company, service and London time' => function () {
        [$headers, $body] = builtNotice();
        foreach (['From: ' . MAIL_FROM, 'To: ' . MAIL_TO, 'Subject: New website enquiry'] as $header) {
            same(true, in_array($header, $headers, true), $header);
        }
        same("A new enquiry has arrived through the website.\r\n\r\n"
            . "Read it: https://example.com/panel/message?id=7\r\n\r\n"
            . "Company (as typed): Example Ñandú Ltd\r\nService: Cabling\r\nDate: 01/07/2026 15:05 (London)\r\n", $body);
    },
    'R6: a company with line breaks adds no header and no line' => function () {
        $expected = preg_grep('~^Message-ID:~', builtNotice()[0], PREG_GREP_INVERT);
        [$headers, $body] = builtNotice("A\r\nBcc: b@example.test\n\n.\u{2028}B\0C");
        same($expected, preg_grep('~^Message-ID:~', $headers, PREG_GREP_INVERT));
        same(true, str_contains($body, "Company (as typed): A Bcc: b@example.test . B C\r\n"), $body);
    },
    'R1, R2: one email to the company, with nothing else about the visitor' => function () {
        [$port, $trusted, $finish] = pretendServer('starttls');
        $log = sendNotice(['host' => '127.0.0.1', 'port' => $port, 'security' => 'starttls', 'cafile' => $trusted] + NOTICE_MAIL);
        $received = $finish();
        same('', $log);
        same(1, substr_count($received, 'RCPT TO'));
        same(true, str_contains($received, 'RCPT TO:<' . company('email') . '>'));
        preg_match('~\r\nDATA\r\n(.*?)\r\n\.\r\n~s', $received, $data);
        $body = mailParts($data[1])[1];
        same(true, str_contains($body, company('site_url') . '/panel/message?id=7'), $body);
        same(true, str_contains($body, 'Company Person Typed') && str_contains($body, 'Service: Several'), $body);
    },
    'R4: a failure does not throw, and the log names only the step' => function () {
        [$port, $trusted, $finish] = pretendServer('refuse-login');
        $log = sendNotice(['host' => '127.0.0.1', 'port' => $port, 'cafile' => $trusted, 'timeout' => 3] + NOTICE_MAIL);
        // The password did reach the server: the log must not repeat it
        same(true, str_contains($finish(), base64_encode(MAIL_PASSWORD)), 'it got as far as the login:');
        same(true, str_contains($log, 'Notice not sent: password 535'), $log);
        foreach ([MAIL_PASSWORD, base64_encode(MAIL_PASSWORD), MAIL_FROM, 'Company Person Typed', company('email')] as $secret) {
            same(false, str_contains($log, $secret), "log has $secret:");
        }
    },
];
