<?php
// A pretend mail server for the tests. It listens on 127.0.0.1 only, serves one connection,
// records every byte it receives and ends. It never sends anything anywhere.
//
//   php fake-smtp.php <mode> <record file> <certificate and key file>
//
// Modes: ok, refuse-login, refuse-recipient, reject, slow, silent (no greeting),
// no-handshake (never starts TLS), plain (answers without TLS).
//
// Modes that start in clear and wait for STARTTLS, as on port 587: starttls, starttls-missing
// (not offered), starttls-refused, starttls-silent (accepts and then says nothing),
// starttls-inject and starttls-inject-long (adds plain text after accepting), starttls-slow.

declare(strict_types=1);

[, $mode, $record, $pem] = $argv;

$server = stream_socket_server('tcp://127.0.0.1:0', context: stream_context_create(['ssl' => ['local_cert' => $pem]]));
echo stream_socket_get_name($server, false), PHP_EOL;
flush();

$client = @stream_socket_accept($server, 20);
if ($client === false) {
    exit;
}
stream_set_timeout($client, 20);

// Records what arrives until the other side hangs up
$drain = function () use ($client, $record): void {
    while (($bytes = @fread($client, 8192)) !== false && $bytes !== '') {
        file_put_contents($record, $bytes, FILE_APPEND);
    }
};

$startTls = str_starts_with($mode, 'starttls');
$encrypt = fn (): bool => @stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER) === true;

if ($mode === 'no-handshake') {
    $drain();
    exit;
}
if (!$startTls && $mode !== 'plain' && !$encrypt()) {
    exit;
}
if ($mode === 'silent') {
    $drain();
    exit;
}

$reply = function (string $line) use ($client, $mode): void {
    if ($mode !== 'slow' && $mode !== 'starttls-slow') {
        @fwrite($client, "$line\r\n");
        return;
    }
    // Each answer is on time by itself, but all of them together are not
    foreach (str_split("$line\r\n", (int) ceil((strlen($line) + 2) / 2)) as $half) {
        usleep(300_000);
        @fwrite($client, $half);
    }
};

$reply('220 pretend.example.test ready');
if ($mode === 'plain') {
    $drain();
    exit;
}

// The part in clear: up to STARTTLS, and then the handshake
while ($startTls && ($line = @fgets($client)) !== false) {
    file_put_contents($record, $line, FILE_APPEND);
    if (str_starts_with($line, 'EHLO')) {
        $offer = $mode === 'starttls-missing' ? '' : "250-STARTTLS\r\n";
        $reply("250-pretend.example.test\r\n{$offer}250 SIZE 1000000");
        continue;
    }
    if ($line !== "STARTTLS\r\n" || $mode === 'starttls-refused') {
        $reply('454 SERVER-TEXT not now');
        $drain();
        exit;
    }
    if (str_starts_with($mode, 'starttls-inject')) {
        // In one piece, so that it all arrives together
        stream_set_chunk_size($client, 65536);
        $first = $mode === 'starttls-inject-long' ? str_pad('220 go', 8190, '.') : '220 go';
        $reply("$first\r\n220 injected");
    } else {
        $reply('220 go');
    }
    if ($mode === 'starttls-silent') {
        $drain();
        exit;
    }
    if (!$encrypt()) {
        exit;
    }
    break;
}

$inData = false;
$logins = 0;
while (($line = @fgets($client)) !== false) {
    file_put_contents($record, $line, FILE_APPEND);
    if ($inData) {
        if ($line === ".\r\n") {
            $inData = false;
            $reply($mode === 'reject' ? '554 SERVER-TEXT rejected' : '250 accepted');
        }
        continue;
    }
    $command = strtoupper(substr($line, 0, 4));
    if ($logins > 0) {
        $logins--;
        $reply($logins > 0 ? '334 UGFzc3dvcmQ6' : ($mode === 'refuse-login' ? '535 SERVER-TEXT no' : '235 ok'));
    } elseif ($command === 'EHLO') {
        $reply("250-pretend.example.test\r\n250 AUTH LOGIN");
    } elseif ($command === 'AUTH') {
        $logins = 2;
        $reply('334 VXNlcm5hbWU6');
    } elseif ($command === 'MAIL') {
        $reply('250 ok');
    } elseif ($command === 'RCPT') {
        $reply($mode === 'refuse-recipient' ? '550 SERVER-TEXT unknown' : '250 ok');
    } elseif ($command === 'DATA') {
        $inData = true;
        $reply('354 go on');
    } else {
        $reply('221 bye');
        break;
    }
}
