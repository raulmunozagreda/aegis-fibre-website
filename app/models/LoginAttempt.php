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

    // Attempts before this one, up to 15 minutes before the last of them. The time counts from
    // that last one, so a block always lasts 15 minutes, and not less if the first was old.
    public function countBefore(int $id, string $ip): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM login_attempts AS a
             JOIN (SELECT MAX(created_at) AS latest FROM login_attempts WHERE ip = ? AND id <> ?) AS b
             WHERE a.ip = ? AND a.id <> ?
               AND b.latest > NOW() - INTERVAL 15 MINUTE
               AND a.created_at > b.latest - INTERVAL 15 MINUTE'
        );
        $statement->execute([$ip, $id, $ip, $id]);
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
