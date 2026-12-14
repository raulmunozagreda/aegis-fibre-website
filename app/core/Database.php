<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    // One connection per request, opened the first time it is needed.
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            // The tests point APP_CONFIG somewhere else so they never touch the real database
            $file = getenv('APP_CONFIG') ?: dirname(__DIR__, 2) . '/config/config.php';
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
                ]
            );
        }
        return self::$pdo;
    }
}
