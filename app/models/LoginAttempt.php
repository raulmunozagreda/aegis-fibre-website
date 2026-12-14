<?php

declare(strict_types=1);

final class LoginAttempt
{
    public function add(string $ip): int
    {
        $db = Database::connection();
        $db->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([$ip]);
        return (int) $db->lastInsertId();
    }

    public function countRecent(string $ip): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE'
        );
        $statement->execute([$ip]);
        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM login_attempts WHERE id = ?')->execute([$id]);
    }

    public function deleteFrom(string $ip): void
    {
        Database::connection()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
    }

    // An address is personal data: it is not kept once it is no longer useful.
    public function deleteOld(): void
    {
        Database::connection()->exec('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    }
}
