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

    public static function markDataChanged(PDO $pdo): void
    {
        $statement = $pdo->prepare(
            "UPDATE AppMetadata
            SET Value = datetime('now', 'localtime')
            WHERE Key = 'last_data_change'"
        );

        $statement->execute();
    }

    public static function getLastDataChange(?string $path = null): ?string
    {
        $pdo = self::connect($path);

        try {
            $statement = $pdo->query(
                "SELECT Value
                FROM AppMetadata
                WHERE Key = 'last_data_change'
                LIMIT 1"
            );

            $value = $statement->fetchColumn();

            return $value !== false ? (string) $value : null;
        } catch (PDOException $exception) {
            /*
             * AppMetadata wird selbst über eine Migration angelegt.
             * Deshalb darf das Fehlen der Tabelle die Anwendung
             * während des Migrationsvorgangs nicht blockieren.
             */
            if (
                str_contains($exception->getMessage(), 'no such table: AppMetadata')
            ) {
                return null;
            }

            throw $exception;
        }
    }
}