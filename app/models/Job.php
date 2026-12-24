<?php

declare(strict_types=1);

final class Job
{
    private const COLUMNS = ['client_id', 'title', 'service', 'area', 'starts_on', 'ends_on', 'status', 'phase'];

    // The only texts that reach ORDER BY. The keys are JobFilters::ORDERS.
    private const ORDER_BY = [
        'newest' => 'j.created_at DESC, j.id DESC',
        'start' => 'j.starts_on IS NULL, j.starts_on, j.id', // without a date, at the end
        'title' => 'j.title, j.id',
        'client' => 'c.company, j.title, j.id',
    ];

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT j.*, c.company FROM jobs j JOIN clients c ON c.id = j.client_id WHERE j.id = ?'
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    // The number of the job that came from a message, or null.
    public function idFromMessage(int $messageId): ?int
    {
        $statement = Database::connection()->prepare('SELECT id FROM jobs WHERE message_id = ?');
        $statement->execute([$messageId]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function ofClient(int $clientId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, title, service, area, starts_on, status, phase FROM jobs
             WHERE client_id = ? ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([$clientId]);
        return $statement->fetchAll();
    }

    public function countByStatus(): array
    {
        return Database::connection()
            ->query('SELECT status, COUNT(*) FROM jobs GROUP BY status')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function count(array $filters): int
    {
        [$where, $values] = $this->where($filters);
        $statement = Database::connection()->prepare(
            "SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id = j.client_id $where"
        );
        $statement->execute($values);
        return (int) $statement->fetchColumn();
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $values] = $this->where($filters);
        $order = self::ORDER_BY[$filters['order']];
        $statement = Database::connection()->prepare(
            "SELECT j.id, j.title, j.service, j.area, j.starts_on, j.status, j.phase, c.company
             FROM jobs j JOIN clients c ON c.id = j.client_id
             $where ORDER BY $order LIMIT :limit OFFSET :offset"
        );
        foreach ($values as $name => $value) {
            $statement->bindValue($name, $value);
        }
        // execute() would send them as text, and LIMIT only accepts numbers
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function phases(int $id): array
    {
        $statement = Database::connection()->prepare('SELECT phase FROM job_phases WHERE job_id = ? ORDER BY phase');
        $statement->execute([$id]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    // Expects data already checked by JobValidator. Returns the number of the new job.
    public function create(array $data, ?int $messageId = null): int
    {
        return Database::transaction(function (PDO $db) use ($data, $messageId): int {
            $db->prepare(
                'INSERT INTO jobs (client_id, message_id, title, service, area, starts_on, ends_on, status, phase)
                 VALUES (:client_id, :message_id, :title, :service, :area, :starts_on, :ends_on, :status, :phase)'
            )->execute($this->columns($data) + ['message_id' => $messageId]);
            $id = (int) $db->lastInsertId();
            $this->addPhases($id, $data['phases']);
            return $id;
        });
    }

    public function update(int $id, array $data): void
    {
        Database::transaction(function (PDO $db) use ($id, $data): void {
            $db->prepare(
                'UPDATE jobs SET client_id = :client_id, title = :title, service = :service, area = :area,
                    starts_on = :starts_on, ends_on = :ends_on, status = :status, phase = :phase
                 WHERE id = :id'
            )->execute($this->columns($data) + ['id' => $id]);
            $db->prepare('DELETE FROM job_phases WHERE job_id = ?')->execute([$id]);
            $this->addPhases($id, $data['phases']);
        });
    }

    // Its phases and notes go with it: the database deletes them.
    public function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM jobs WHERE id = ?')->execute([$id]);
    }

    private function addPhases(int $id, array $phases): void
    {
        $statement = Database::connection()->prepare('INSERT INTO job_phases (job_id, phase) VALUES (?, ?)');
        foreach ($phases as $phase) {
            $statement->execute([$id, $phase]);
        }
    }

    // What was left empty is stored as NULL.
    private function columns(array $data): array
    {
        $columns = [];
        foreach (self::COLUMNS as $field) {
            $columns[$field] = $data[$field] === '' ? null : $data[$field];
        }
        return $columns;
    }

    // Returns [WHERE clause, values]. The clause is made only of fixed texts.
    private function where(array $filters): array
    {
        $conditions = [];
        $values = [];
        if ($filters['q'] !== '') {
            // MySQL does not let one placeholder be used three times
            $conditions[] = '(j.title LIKE :in_title OR c.company LIKE :in_company OR j.area LIKE :in_area)';
            $values = array_fill_keys(['in_title', 'in_company', 'in_area'], JobFilters::like($filters['q']));
        }
        foreach (['status', 'phase', 'service'] as $column) {
            if ($filters[$column] !== '') {
                $conditions[] = "j.$column = :$column";
                $values[$column] = $filters[$column];
            }
        }
        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $values];
    }
}
