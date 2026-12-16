<?php

declare(strict_types=1);

// Messages sent through the contact form, by address, to limit how many there can be.
final class FormAttempt
{
    public function add(string $ip): int
    {
        $db = Database::connection();
        $db->prepare('INSERT INTO form_attempts (ip) VALUES (?)')->execute([$ip]);
        return (int) $db->lastInsertId();
    }

    public function countOthers(int $id, string $ip): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM form_attempts
             WHERE ip = ? AND id <> ? AND created_at > NOW() - INTERVAL 1 HOUR'
        );
        $statement->execute([$ip, $id]);
        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM form_attempts WHERE id = ?')->execute([$id]);
    }

    public function deleteFrom(string $ip): void
    {
        Database::connection()->prepare('DELETE FROM form_attempts WHERE ip = ?')->execute([$ip]);
    }

    // An address is personal data: it is not kept once it is no longer useful.
    public function deleteOld(): void
    {
        Database::connection()->exec('DELETE FROM form_attempts WHERE created_at <= NOW() - INTERVAL 1 HOUR');
    }
}
