<?php
// Sends one email to one address through an authenticated server, over verified TLS, within one
// time limit for the whole conversation (spec 003, R4 and R6). There are two ways to get to TLS: from the first
// byte (port 465), or by asking for it with STARTTLS after a short exchange in clear (port 587).
// The port decides, unless the 'security' setting says 'tls' or 'starttls'. Either way, the login
// and the message only travel encrypted.
//
// A failure is a RuntimeException whose message is the step that failed and, if the server
// answered, its code: "password 535". It is safe to log: it never carries the server's text,
// an address or a key.

declare(strict_types=1);

final class SmtpClient
{
    // The visitor waits for this: the thank-you page comes after the email. A setting can ask
    // for less, never for more.
    private const MAX_SECONDS = 10;

    // No answer of a mail server is this long
    private const MAX_REPLY = 65536;

    public readonly int $limit;

    public readonly bool $startTls;

    private float $deadline = 0;

    /** @var resource|null */
    private $socket = null;

    // $settings is the 'mail' block of the private settings.
    public function __construct(#[SensitiveParameter] private readonly array $settings)
    {
        $seconds = (int) ($settings['timeout'] ?? 0);
        $this->limit = $seconds > 0 ? min($seconds, self::MAX_SECONDS) : self::MAX_SECONDS;
        $security = $settings['security'] ?? '';
        $this->startTls = $security === 'starttls'
            || ($security === '' && (int) ($settings['port'] ?? 0) === 587);
    }

    // $message holds headers and body, with CRLF line breaks. The sender is the mailbox itself.
    public function send(string $to, string $message): void
    {
        $from = (string) ($this->settings['user'] ?? '');
        // They go inside commands, where a line break would start another one
        foreach ([$from, $to] as $address) {
            if (preg_match('~^[^\s\p{Cc}<>,;"@]+@[^\s\p{Cc}<>,;"@]+$~Du', $address) !== 1) {
                throw new RuntimeException('settings');
            }
        }

        // A misspelt value must not quietly pick one of the two ways
        if (!in_array($this->settings['security'] ?? '', ['', 'tls', 'starttls'], true)) {
            throw new RuntimeException('settings');
        }

        $this->deadline = microtime(true) + $this->limit;
        try {
            $hello = 'EHLO ' . substr(strrchr($from, '@'), 1);
            $this->connect();
            if (!$this->startTls) {
                $this->encrypt();
            }
            $this->expect('greeting', null, 220);
            $offer = $this->expect('hello', $hello, 250);
            if ($this->startTls) {
                $this->upgrade($offer);
                // What the server said in clear may have been forged: it is asked again
                $this->expect('hello', $hello, 250);
            }
            $this->expect('login', 'AUTH LOGIN', 334);
            $this->expect('user', base64_encode($from), 334);
            $this->expect('password', base64_encode((string) ($this->settings['password'] ?? '')), 235);
            $this->expect('sender', "MAIL FROM:<$from>", 250);
            $this->expect('recipient', "RCPT TO:<$to>", 250, 251);
            $this->expect('data', 'DATA', 354);
            // A line holding only "." ends the message, so lines starting with one get another
            $data = preg_replace('~^\.~m', '..', rtrim($message, "\r\n"));
            $this->expect('message', "$data\r\n.", 250);
            // The server has the message now: nothing from here on may report a failure
            @fwrite($this->socket, "QUIT\r\n");
        } finally {
            if ($this->socket !== null) {
                fclose($this->socket);
                $this->socket = null;
            }
        }
    }

    // Connects in clear and encrypts afterwards, also on port 465, instead of opening "ssl://":
    // that one gives each of the two steps a time limit of its own, so together they could take
    // twice as long.
    private function connect(): void
    {
        $host = (string) ($this->settings['host'] ?? '');
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false,
            'peer_name' => $host];
        // Without it PHP uses the certificates of the system
        if (($this->settings['cafile'] ?? '') !== '') {
            $ssl['cafile'] = $this->settings['cafile'];
        }

        $socket = @stream_socket_client(
            "tcp://$host:" . (int) ($this->settings['port'] ?? 0),
            $errno,
            $error,
            $this->limit,
            STREAM_CLIENT_CONNECT,
            stream_context_create(['ssl' => $ssl])
        );
        if ($socket === false) {
            throw new RuntimeException('connect');
        }
        $this->socket = $socket;
        // Nothing may block: every wait goes through wait(), which watches the deadline
        stream_set_blocking($socket, false);
    }

    // Asks for TLS on a connection that is still in clear. $offer is the answer to EHLO.
    private function upgrade(string $offer): void
    {
        if (preg_match('~^250[ -]STARTTLS(?: [^\r\n]*)?\r?$~mi', $offer) !== 1) {
            throw new RuntimeException('starttls');
        }
        $answer = $this->expect('starttls', 'STARTTLS', 220);
        // STARTTLS injection: whoever sits in the middle can add plain text after the answer, to be
        // read later as if it had arrived encrypted. So there must be that one answer and no more,
        // neither in what was read nor waiting to be read.
        if (preg_match('~^(?:220-[^\n]*\n)*220(?: [^\n]*)?\n$~D', $answer) !== 1
            || (string) @fread($this->socket, 8192) !== '') {
            throw new RuntimeException('starttls');
        }
        $this->encrypt();
    }

    private function encrypt(): void
    {
        $socket = $this->socket;
        $methods = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        // 0 means that the handshake needs more from the server
        while (($done = @stream_socket_enable_crypto($socket, true, $methods)) === 0) {
            $this->wait('tls');
        }
        if ($done !== true) {
            throw new RuntimeException('tls');
        }
    }

    // Writes the line, if there is one, requires one of those reply codes and returns the answer.
    private function expect(string $step, #[SensitiveParameter] ?string $line, int ...$codes): string
    {
        if ($line !== null) {
            $this->write($step, "$line\r\n");
        }
        [$code, $answer] = $this->reply($step);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException("$step $code");
        }
        return $answer;
    }

    private function write(string $step, #[SensitiveParameter] string $bytes): void
    {
        while ($bytes !== '') {
            $written = @fwrite($this->socket, $bytes);
            if ($written === false) {
                throw new RuntimeException($step);
            }
            $bytes = substr($bytes, $written);
            if ($bytes !== '') {
                $this->wait($step, writing: true);
            }
        }
    }

    // Reads one answer, which may take several lines ("250-..." and then "250 ..."), and
    // returns its code and its text.
    private function reply(string $step): array
    {
        $reply = '';
        while (preg_match('~(?:^|\n)(\d{3})(?: [^\n]*)?\n$~D', $reply, $last) !== 1) {
            // Also checked here: a server that never stops talking must not stop the clock
            if (microtime(true) >= $this->deadline || strlen($reply) > self::MAX_REPLY) {
                throw new RuntimeException($step);
            }
            $bytes = @fread($this->socket, 8192);
            if ($bytes !== false && $bytes !== '') {
                $reply .= $bytes;
            } elseif (feof($this->socket)) {
                throw new RuntimeException($step);
            } else {
                $this->wait($step);
            }
        }
        return [(int) $last[1], $reply];
    }

    // Waits until the server can be read from (or written to), or throws at the deadline.
    private function wait(string $step, bool $writing = false): void
    {
        $left = $this->deadline - microtime(true);
        $read = $writing ? [] : [$this->socket];
        $write = $writing ? [$this->socket] : [];
        $except = null;
        if ($left <= 0 || !@stream_select($read, $write, $except, (int) $left, (int) (fmod($left, 1) * 1_000_000))) {
            throw new RuntimeException($step);
        }
    }
}
