<?php
// The SMTP client, against the pretend server of fake-smtp.php.
// Nothing here leaves the machine. Every value is made up. Helpers come from run.php.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

const MAIL_FROM = 'web@sender.example.test';
const MAIL_TO = 'inbox@business.example.test';
const MAIL_PASSWORD = 'made-up-password-123';
// The client sends what it is given: what the notice says is tested with the notice
const MESSAGE = "Subject: Test\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nLine one: áéíóú ñ 😀\r\nLine two\r\n";

// Makes a self-signed certificate with that name and returns the folder files [certificate, both]
function certificate(string $name): array
{
    static $made = [];
    static $folder = null;
    if ($folder === null) {
        $folder = sys_get_temp_dir() . '/mail-test-' . bin2hex(random_bytes(6));
        mkdir($folder);
        register_shutdown_function(function () use ($folder) {
            array_map('unlink', glob("$folder/*"));
            rmdir($folder);
        });
        // PHP on Windows often finds no OpenSSL configuration, so the test brings its own
        file_put_contents("$folder/openssl.cnf",
            "[req]\ndistinguished_name=dn\n[dn]\n[ca]\nbasicConstraints=CA:TRUE\n");
    }
    if (!isset($made[$name])) {
        $options = ['config' => "$folder/openssl.cnf", 'digest_alg' => 'sha256', 'x509_extensions' => 'ca',
            'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        $request = openssl_csr_new(['commonName' => $name], $key, $options);
        $signed = openssl_csr_sign($request, null, $key, 2, $options, random_int(1, 999999));
        openssl_x509_export($signed, $certificate);
        openssl_pkey_export($key, $private, null, $options);
        $file = "$folder/" . count($made);
        file_put_contents("$file.crt", $certificate);
        file_put_contents("$file.pem", $certificate . $private);
        $made[$name] = ["$file.crt", "$file.pem"];
    }
    return $made[$name];
}

// Starts a pretend server. Returns [port, certificate to trust, finish]. finish() stops it and
// gives what it received.
function pretendServer(string $mode, string $certificate = '127.0.0.1'): array
{
    [$trusted, $pem] = certificate($certificate);
    $record = dirname($pem) . '/record-' . bin2hex(random_bytes(6));
    $process = proc_open([PHP_BINARY, __DIR__ . '/fake-smtp.php', $mode, $record, $pem], [1 => ['pipe', 'w']], $pipes);
    $address = trim((string) fgets($pipes[1]));
    same(true, str_contains($address, ':'), 'the pretend server started:');

    $finish = function () use ($process, $pipes, $record): string {
        for ($try = 0; $try < 200 && proc_get_status($process)['running']; $try++) {
            usleep(25_000);
        }
        proc_terminate($process);
        fclose($pipes[1]);
        proc_close($process);
        return is_file($record) ? file_get_contents($record) : '';
    };
    return [(int) substr(strrchr($address, ':'), 1), $trusted, $finish];
}

// Sends $message to a pretend server. Returns [failure or null, what the server received, seconds].
function sendTo(string $mode, array $settings = [], ?string $message = null, string $certificate = '127.0.0.1'): array
{
    [$port, $trusted, $finish] = pretendServer($mode, $certificate);
    $client = new SmtpClient($settings + [
        'host' => '127.0.0.1',
        'port' => $port,
        'user' => MAIL_FROM,
        'password' => MAIL_PASSWORD,
        'cafile' => $trusted,
        'timeout' => 5,
    ]);
    $start = microtime(true);
    $failure = null;
    try {
        $client->send(MAIL_TO, $message ?? MESSAGE);
    } catch (RuntimeException $e) {
        $failure = $e->getMessage();
    }
    $seconds = microtime(true) - $start;

    return [$failure, $finish(), $seconds];
}

// The commands a server received, without the content of the message
function commands(string $received): string
{
    return preg_replace('~\r\nDATA\r\n.*?\r\n\.\r\n~s', "\r\nDATA\r\n", $received);
}

return [
    'one email, to one recipient, after logging in, with accents intact' => function () {
        [$failure, $received] = sendTo('ok');
        same(null, $failure);
        same(
            ['EHLO sender.example.test', 'AUTH LOGIN', base64_encode(MAIL_FROM), base64_encode(MAIL_PASSWORD),
                'MAIL FROM:<' . MAIL_FROM . '>', 'RCPT TO:<' . MAIL_TO . '>', 'DATA', 'QUIT'],
            explode("\r\n", rtrim(commands($received)))
        );
        same(1, preg_match('~\r\nDATA\r\n(.*?)\r\n\.\r\n~s', $received, $data), 'data:');
        same(rtrim(MESSAGE), $data[1], 'the message arrives as built:');
    },
    'a lone dot and mail commands in the message are only text' => function () {
        $message = "Subject: x\r\n\r\nHello\r\n.\r\nMAIL FROM:<x@example.test>\r\nRCPT TO:<y@example.test>\r\nQUIT";
        [$failure, $received] = sendTo('ok', [], $message);
        same(null, $failure);
        same(1, substr_count($received, "\r\n.\r\n"), 'one end of data:');
        same(true, str_contains($received, "Hello\r\n..\r\nMAIL FROM:<x@example.test>"), 'still inside the data:');
    },
    'a line starting with a dot is doubled, whoever built the message' => function () {
        [$failure, $received] = sendTo('ok', [], "Subject: x\r\n\r\n.\r\n.QUIT");
        same(null, $failure);
        same(true, str_contains($received, "\r\n\r\n..\r\n..QUIT\r\n.\r\n"));
    },
    'an address that is not one is never put in a command' => function () {
        foreach (["a@example.test>\r\nRCPT TO:<b@example.test", 'a@example.test,b@example.test', ''] as $to) {
            $client = new SmtpClient(['host' => '127.0.0.1', 'port' => 1, 'user' => MAIL_FROM, 'password' => 'x']);
            try {
                $client->send($to, MESSAGE);
                $failure = null;
            } catch (RuntimeException $e) {
                $failure = $e->getMessage();
            }
            same('settings', $failure, json_encode($to));
        }
    },
    'no login or data with a certificate that is not trusted or is for another host' => function () {
        // Signed by nobody the client knows: by the system, and with another certificate as trusted
        foreach ([['cafile' => ''], ['cafile' => certificate('other.example.test')[0]]] as $settings) {
            [$failure, $received] = sendTo('ok', $settings);
            same('tls', $failure);
            same('', $received, 'untrusted:');
        }
        // Trusted, but the name is not the one connected to
        [$trusted] = certificate('other.example.test');
        [$failure, $received] = sendTo('ok', ['cafile' => $trusted], null, 'other.example.test');
        same('tls', $failure);
        same('', $received, 'wrong name:');
    },
    'no login or data to a server without encryption' => function () {
        [$failure, $received] = sendTo('plain', ['timeout' => 2]);
        same('tls', $failure);
        foreach (['EHLO', 'AUTH', 'MAIL', base64_encode(MAIL_PASSWORD), 'Subject'] as $needle) {
            same(false, str_contains($received, $needle), "$needle:");
        }
    },
    'a refused login, recipient or message fails, naming only the step and the code' => function () {
        foreach (['refuse-login' => 'password 535', 'refuse-recipient' => 'recipient 550', 'reject' => 'message 554'] as $mode => $expected) {
            [$failure, $received] = sendTo($mode);
            same($expected, $failure, $mode);
            if ($mode === 'refuse-login') {
                same(false, str_contains($received, 'MAIL FROM'), 'nothing after a refused login:');
            }
        }
    },
    'with nothing listening it fails within the limit' => function () {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);
        $client = new SmtpClient(['host' => '127.0.0.1', 'port' => $port, 'user' => MAIL_FROM, 'password' => 'x', 'timeout' => 1]);
        $start = microtime(true);
        try {
            $client->send(MAIL_TO, MESSAGE);
            $failure = null;
        } catch (RuntimeException $e) {
            $failure = $e->getMessage();
        }
        same('connect', $failure);
        same(true, microtime(true) - $start < 3, 'in time:');
    },
    'silent and slow servers fail within one limit for the whole conversation' => function () {
        foreach (['no-handshake' => 'tls', 'silent' => 'greeting', 'slow' => null] as $mode => $step) {
            [$failure, , $seconds] = sendTo($mode, ['timeout' => 2]);
            same(true, $failure !== null, "$mode fails:");
            if ($step !== null) {
                same($step, $failure, $mode);
            }
            same(true, $seconds >= 1.5 && $seconds < 3.5, "$mode took $seconds s:");
        }
    },
    'port 587 means STARTTLS, any other port TLS from the start, unless the setting says' => function () {
        $base = ['host' => 'h', 'user' => MAIL_FROM, 'password' => 'x'];
        same(false, (new SmtpClient(['port' => 465] + $base))->startTls);
        same(true, (new SmtpClient(['port' => 587] + $base))->startTls);
        same(true, (new SmtpClient(['port' => '587', 'security' => ''] + $base))->startTls);
        same(true, (new SmtpClient(['port' => 2525, 'security' => 'starttls'] + $base))->startTls);
        same(false, (new SmtpClient(['port' => 587, 'security' => 'tls'] + $base))->startTls);
        // A misspelt value must not quietly pick one of the two
        [$failure, $received] = sendTo('ok', ['security' => 'none']);
        same('settings', $failure);
        same('', $received);
    },
    'with STARTTLS: greeting and STARTTLS in clear, then everything else encrypted' => function () {
        [$failure, $received] = sendTo('starttls', ['security' => 'starttls']);
        same(null, $failure);
        same(
            ['EHLO sender.example.test', 'STARTTLS', 'EHLO sender.example.test', 'AUTH LOGIN',
                base64_encode(MAIL_FROM), base64_encode(MAIL_PASSWORD), 'MAIL FROM:<' . MAIL_FROM . '>',
                'RCPT TO:<' . MAIL_TO . '>', 'DATA', 'QUIT'],
            explode("\r\n", rtrim(commands($received)))
        );
        preg_match('~\r\nDATA\r\n(.*?)\r\n\.\r\n~s', $received, $data);
        same(rtrim(MESSAGE), $data[1], 'the message arrives as built:');
    },
    'STARTTLS not offered or refused: no login and no data' => function () {
        $hello = "EHLO sender.example.test\r\n";
        foreach (['starttls-missing' => ['starttls', $hello], 'starttls-refused' => ['starttls 454', "{$hello}STARTTLS\r\n"]] as $mode => [$step, $sent]) {
            [$failure, $received] = sendTo($mode, ['security' => 'starttls']);
            same($step, $failure, $mode);
            same($sent, $received, $mode);
        }
    },
    'with STARTTLS, no login or data with a bad certificate' => function () {
        [$other] = certificate('other.example.test');
        foreach ([['', '127.0.0.1'], [$other, '127.0.0.1'], [$other, 'other.example.test']] as [$cafile, $name]) {
            [$failure, $received] = sendTo('starttls', ['security' => 'starttls', 'cafile' => $cafile], null, $name);
            same('tls', $failure);
            same("EHLO sender.example.test\r\nSTARTTLS\r\n", $received);
        }
    },
    'plain text slipped in after the STARTTLS answer is not taken as a later answer' => function () {
        // The second one fills a whole read, so what follows is still waiting to be read
        foreach (['starttls-inject', 'starttls-inject-long'] as $mode) {
            [$failure, $received] = sendTo($mode, ['security' => 'starttls']);
            same('starttls', explode(' ', (string) $failure)[0], $mode);
            same("EHLO sender.example.test\r\nSTARTTLS\r\n", $received, $mode);
        }
    },
    'with STARTTLS, silent and slow servers fail within the same single limit' => function () {
        foreach (['no-handshake' => 'greeting', 'starttls-silent' => 'tls', 'starttls-slow' => null] as $mode => $step) {
            [$failure, $received, $seconds] = sendTo($mode, ['security' => 'starttls', 'timeout' => 2]);
            same(true, $failure !== null, "$mode fails:");
            if ($step !== null) {
                same($step, $failure, $mode);
            }
            same(false, str_contains($received, 'Subject'), "$mode got no message:");
            if ($step !== null) {
                same(false, str_contains($received, 'AUTH'), "$mode got no login:");
            }
            same(true, $seconds >= 1.5 && $seconds < 3.5, "$mode took $seconds s:");
        }
    },
    'the limit is 10 seconds, and a setting can only shorten it' => function () {
        $base = ['host' => 'h', 'port' => 465, 'user' => MAIL_FROM, 'password' => 'x'];
        same(10, (new SmtpClient($base))->limit);
        same(10, (new SmtpClient(['timeout' => 600] + $base))->limit);
        same(10, (new SmtpClient(['timeout' => 0] + $base))->limit);
        same(3, (new SmtpClient(['timeout' => 3] + $base))->limit);
    },
];
