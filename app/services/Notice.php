<?php
// Tells the owner by email that a message has arrived (spec 003). The message is already stored
// when this runs, so nothing here may stop the visitor.

declare(strict_types=1);

final class Notice
{
    private const SUBJECT = 'New website enquiry';

    // The mail block of config.php, or null if it is not filled in.
    public static function settings(array $config): ?array
    {
        $mail = $config['mail'] ?? [];
        foreach (['host', 'port', 'user', 'password'] as $key) {
            if (($mail[$key] ?? '') === '') {
                return null;
            }
        }
        return $mail;
    }

    // Headers and body. $company is the only text written by the visitor.
    public static function message(
        string $from,
        string $to,
        string $link,
        string $company,
        string $service,
        DateTimeInterface $date
    ): string {
        $date = DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('Europe/London'));

        $headers = [
            'Date: ' . $date->format(DATE_RFC2822),
            "From: $from",
            "To: $to",
            'Subject: ' . self::SUBJECT,
            'Message-ID: <' . bin2hex(random_bytes(16)) . strrchr($from, '@') . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        // Our link goes first: a mail program may make a link out of what the visitor typed
        $body = implode("\r\n", [
            'A new enquiry has arrived through the website.',
            '',
            "Read it: $link",
            '',
            // On one line, so it cannot pass for another line of the notice
            'Company (as typed): ' . preg_replace('~[\p{Cc}\p{Zl}\p{Zp}]+~u', ' ', $company),
            "Service: $service",
            'Date: ' . $date->format('d/m/Y H:i') . ' (London)',
        ]) . "\r\n";

        // base64 keeps accents intact, lines short and no line that is only a "."
        return implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
    }

    public static function send(int $id, string $company, string $service): void
    {
        try {
            $file = configFile('config.php');
            $mail = self::settings(is_file($file) ? require $file : []);
            if ($mail === null) {
                return;
            }

            // The notice is in English, whatever the language of the visitor
            $visitorLanguage = lang();
            lang('en');
            $serviceName = workName($service);
            lang($visitorLanguage);

            $link = company('site_url') . pageUrl('panel_message', ['id' => $id], 'en');
            $to = company('email');
            $message = self::message($mail['user'], $to, $link, $company, $serviceName, new DateTimeImmutable());
            (new SmtpClient($mail))->send($to, $message);
        } catch (RuntimeException $error) {
            // SmtpClient puts only the step and the reply code in its messages
            error_log('Notice not sent: ' . $error->getMessage());
        } catch (Throwable $error) {
            error_log('Notice not sent: ' . $error::class);
        }
    }
}
