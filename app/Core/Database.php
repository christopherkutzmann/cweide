<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    public static function connect(?string $path = null): PDO
    {
        if ($path === null) {
            $config = require __DIR__ . '/../../config/config.php';
            $path = $config['database']['path'];
        }

        $pdo = new PDO('sqlite:' . $path);

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        $pdo->setAttribute(
            PDO::ATTR_EMULATE_PREPARES,
            false
        );

        $pdo->setAttribute(
            PDO::ATTR_STRINGIFY_FETCHES,
            false
        );

        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }
}