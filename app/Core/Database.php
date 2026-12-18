<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    /** @var array<string, mixed> */
    private static array $config = [];
    private static ?PDO $connection = null;

    /** @param array<string, mixed> $config */
    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$connection = null;
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        foreach (['host', 'database', 'username'] as $required) {
            if (empty(self::$config[$required]) && self::$config[$required] !== '0') {
                throw new RuntimeException("Database configuration '{$required}' is missing.");
            }
        }

        $host = (string) self::$config['host'];
        $port = (int) (self::$config['port'] ?? 3306);
        $database = (string) self::$config['database'];
        $charset = (string) (self::$config['charset'] ?? 'utf8mb4');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );

        try {
            self::$connection = new PDO(
                $dsn,
                (string) self::$config['username'],
                (string) (self::$config['password'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]
            );
        } catch (PDOException $exception) {
            throw new RuntimeException('Could not connect to the database. Check .env settings.', 0, $exception);
        }

        return self::$connection;
    }
}
