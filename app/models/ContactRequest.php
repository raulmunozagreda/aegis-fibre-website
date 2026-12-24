<?php

declare(strict_types=1);

final class ContactRequest
{
    // Expects data already checked by ContactValidator. Returns the number of the new message.
    public function save(array $data, string $language): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO contact_requests (company, name, phone, email, service, message, language, privacy_accepted_at)
             VALUES (:company, :name, :phone, :email, :service, :message, :language, NOW())'
        );
        $statement->execute([
            'company' => $data['company'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'service' => $data['service'],
            'message' => $data['message'] !== '' ? $data['message'] : null,
            'language' => $language,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    // ['new' => 3, 'contacted' => 0, 'closed' => 12]
    public function countByStatus(): array
    {
        $found = Database::connection()
            ->query('SELECT status, COUNT(*) FROM contact_requests GROUP BY status')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $found) + array_fill_keys(STATUSES, 0);
    }

    // ['2026-12' => 4]: only the months with messages
    public function countByMonth(string $since): array
    {
        $query = Database::connection()->prepare(
            'SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, COUNT(*) FROM contact_requests
             WHERE created_at >= ? GROUP BY month'
        );
        $query->execute([$since]);
        return $query->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // The most requested first
    public function countByService(): array
    {
        return Database::connection()
            ->query('SELECT service, COUNT(*) AS total FROM contact_requests GROUP BY service ORDER BY total DESC')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Newest first. $status null means all of them.
    public function page(?string $status, int $limit, int $offset): array
    {
        $where = $status === null ? '' : 'WHERE status = :status';
        $statement = Database::connection()->prepare(
            "SELECT id, company, name, service, status, created_at,
                    created_at < NOW() - INTERVAL 12 MONTH AS is_old
             FROM contact_requests $where
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );
        if ($status !== null) {
            $statement->bindValue('status', $status);
        }
        // execute() would send them as text, and LIMIT only accepts numbers
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT *, created_at < NOW() - INTERVAL 12 MONTH AS is_old FROM contact_requests WHERE id = ?'
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    // Keeps the message for this transaction only. False if it is not there.
    public function lock(int $id): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM contact_requests WHERE id = ? FOR UPDATE');
        $statement->execute([$id]);
        return $statement->fetchColumn() !== false;
    }

    public function setStatus(int $id, string $status): void
    {
        Database::connection()
            ->prepare('UPDATE contact_requests SET status = ? WHERE id = ?')
            ->execute([$status, $id]);
    }

    public function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM contact_requests WHERE id = ?')->execute([$id]);
    }
}
