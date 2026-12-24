<?php

declare(strict_types=1);

final class JobNote
{
    // Newest first.
    public function ofJob(int $jobId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, body, created_at FROM job_notes WHERE job_id = ? ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([$jobId]);
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM job_notes WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public function add(int $jobId, string $body): void
    {
        Database::connection()->prepare('INSERT INTO job_notes (job_id, body) VALUES (?, ?)')->execute([$jobId, $body]);
    }

    public function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM job_notes WHERE id = ?')->execute([$id]);
    }
}
