<?php

declare(strict_types=1);

final class Client
{
    // Every client with how many jobs it has, by company.
    public function all(): array
    {
        return Database::connection()->query(
            'SELECT c.id, c.company, c.contact_name, COUNT(j.id) AS jobs
             FROM clients c LEFT JOIN jobs j ON j.client_id = c.id
             GROUP BY c.id, c.company, c.contact_name
             ORDER BY c.company, c.id'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM clients WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    // Expects data already checked by ClientValidator. Returns the number of the new client.
    public function create(array $data): int
    {
        Database::connection()
            ->prepare('INSERT INTO clients (company, contact_name, phone, email) VALUES (:company, :contact_name, :phone, :email)')
            ->execute($this->columns($data));
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        Database::connection()
            ->prepare('UPDATE clients SET company = :company, contact_name = :contact_name, phone = :phone, email = :email WHERE id = :id')
            ->execute($this->columns($data) + ['id' => $id]);
    }

    // False if it has jobs: the database does not let it go.
    public function delete(int $id): bool
    {
        try {
            Database::connection()->prepare('DELETE FROM clients WHERE id = ?')->execute([$id]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1451) {
                return false;
            }
            throw $error;
        }
        return true;
    }

    // What was left empty is stored as NULL.
    private function columns(array $data): array
    {
        $columns = [];
        foreach (ClientValidator::FIELDS as $field) {
            $columns[$field] = $data[$field] === '' ? null : $data[$field];
        }
        return $columns;
    }
}
