<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    // One connection per request, opened the first time it is needed.
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $file = configFile('config.php');
            if (!is_file($file)) {
                throw new RuntimeException('Missing config/config.php. Copy config/config.example.php.');
            }
            $db = (require $file)['db'];
            self::$pdo = new PDO(
                "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
                $db['user'],
                $db['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Real prepared statements: MySQL receives the query and the data separately
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                    // Each host has its own time zone. Dates are always stored in UTC and
                    // londonTime() converts them when they are shown.
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
                ]
            );
        }
        return self::$pdo;
    }

    // Everything that $work writes is saved together, or nothing is. Called inside another one, it
    // joins it.
    public static function transaction(callable $work): mixed
    {
        $db = self::connection();
        if ($db->inTransaction()) {
            return $work($db);
        }
        $db->beginTransaction();
        try {
            $result = $work($db);
            $db->commit();
            return $result;
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
}
