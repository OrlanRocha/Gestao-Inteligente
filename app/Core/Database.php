<?php

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require __DIR__ . '/../Config/config.php';
        $db = $config['database'];

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $db['driver'],
            $db['host'],
            $db['port'],
            $db['database'],
            $db['charset']
        );

        try {
            self::$connection = new PDO($dsn, $db['username'], $db['password'], $db['options']);
        } catch (PDOException $exception) {
            throw new RuntimeException('Não foi possível conectar ao banco de dados: ' . $exception->getMessage(), 0, $exception);
        }

        return self::$connection;
    }
}
