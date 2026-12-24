<?php
// Replaces everything in the panel with made-up rows. Only the demo uses it (spec 006).

declare(strict_types=1);

final class Demo
{
    // Children first, so that no foreign key stops the deletion
    private const TABLES = ['job_notes', 'job_phases', 'jobs', 'clients', 'contact_requests'];

    public function count(string $table): int
    {
        // A table name cannot be a placeholder: only the ones of the list
        if (!in_array($table, self::TABLES, true)) {
            throw new InvalidArgumentException('table');
        }
        return (int) Database::connection()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    // $rows: table => list of rows. Saved whole, or not at all.
    public function replace(array $rows): void
    {
        Database::transaction(function (PDO $db) use ($rows): void {
            // DELETE and not TRUNCATE, which cannot be undone inside a transaction
            foreach (self::TABLES as $table) {
                $db->exec("DELETE FROM $table");
            }
            foreach (array_reverse(self::TABLES) as $table) {
                foreach ($rows[$table] as $row) {
                    // The names of the columns are ours, from DemoData: nothing typed by a visitor
                    $columns = implode(', ', array_keys($row));
                    $marks = implode(', ', array_fill(0, count($row), '?'));
                    $db->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($row));
                }
            }
        });
    }
}
