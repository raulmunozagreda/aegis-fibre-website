<?php
// Who can enter the private panel. There is one user, so there is only a password.

declare(strict_types=1);

final class Auth
{
    public const IDLE_SECONDS = 30 * 60;
    private const MAX_ATTEMPTS = 5;

    // Returns null when the password is right, or the key of the message to show.
    public static function logIn(string $password, string $address): ?string
    {
        // Anyone may enter the demo: there is nothing real in it
        if (isDemo()) {
            session_regenerate_id(true);
            $_SESSION = [];
            self::open(self::passwordHash(), time());
            return null;
        }

        $hash = self::passwordHash();
        if ($hash === null) {
            return 'panel.no_password';
        }

        // Written down before checking the password. The other way round, many requests sent at
        // the same time would all find the counter still at zero.
        $attempts = new LoginAttempt();
        $origin = self::origin($address);
        $attempts->deleteOld();
        $id = $attempts->add($origin);
        if ($attempts->countBefore($id, $origin) >= self::MAX_ATTEMPTS) {
            $attempts->delete($id); // insisting while blocked does not make the wait longer
            return 'panel.blocked';
        }
        if (!password_verify($password, $hash)) {
            return 'panel.wrong_password';
        }

        $attempts->deleteFrom($origin);
        session_regenerate_id(true); // whoever knew the old session number is left outside
        $_SESSION = [];
        self::open($hash, time());
        return null;
    }

    // Where the login leads: the message of that number, or the summary. Never anywhere else.
    public static function destination(mixed $id): string
    {
        $number = wholeNumber($id);
        return $number > 0 ? pageUrl('panel_message', ['id' => $number]) : url('panel_summary');
    }

    public static function open(string $hash, int $now): void
    {
        $_SESSION['panel'] = ['seen' => $now, 'key' => self::key($hash)];
    }

    // Also counts as activity: the 30 minutes start again.
    public static function isLoggedIn(?string $hash, int $now): bool
    {
        $panel = $_SESSION['panel'] ?? null;
        if ($panel === null || $hash === null
            || $now - $panel['seen'] > self::IDLE_SECONDS
            || !hash_equals(self::key($hash), $panel['key'])) {
            unset($_SESSION['panel']);
            return false;
        }
        $_SESSION['panel']['seen'] = $now;
        return true;
    }

    public static function logOut(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    // null while tools/panel-password.php has not been run.
    public static function passwordHash(): ?string
    {
        if (isDemo()) {
            return 'demo';
        }
        $file = configFile('panel.php');
        return is_file($file) ? (require $file)['password_hash'] : null;
    }

    // A home connection with IPv6 has millions of addresses that share the first half, so
    // only that half counts. Otherwise the limit could be skipped by changing address.
    public static function origin(string $address): string
    {
        $bytes = @inet_pton($address);
        return $bytes !== false && strlen($bytes) === 16
            ? inet_ntop(substr($bytes, 0, 8) . str_repeat("\0", 8))
            : $address;
    }

    // Changes when the password changes, so sessions opened with the old one stop working.
    private static function key(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
