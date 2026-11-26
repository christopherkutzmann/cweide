<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\MigrationRunner;
use App\Services\BackupService;
use RuntimeException;
use SQLite3;
use Throwable;

class DatabaseController
{
    public function index(): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        $backupDirectory = $config['database']['backup_directory'];

        $backups = glob($backupDirectory . '/cweide-*.db') ?: [];

        rsort($backups, SORT_STRING);

        $backups = array_map(
            static function (string $file): string {
                return basename($file);
            },
            $backups
        );

        $migrationRunner = new MigrationRunner(Database::connect());

        $migrations = $migrationRunner->status();

        $pendingCount = count(array_filter(
            $migrations,
            static fn(array $migration): bool => !$migration['applied']
        ));

        $successMessage = $_SESSION['database_success'] ?? null;
        $errorMessage = $_SESSION['database_error'] ?? null;

        unset(
            $_SESSION['database_success'],
            $_SESSION['database_error']
        );

        // API-Zugangsdaten
        $apiToken = $config['api']['token'] ?? '';

        $scheme = (
            isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
        ) ? 'https' : 'http';

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $apiUrl = $scheme . '://' . $host . '/api/database';

        require __DIR__ . '/../Views/Database/index.php';
    }

    public function migrate(): void
    {
        try {
            $migrationRunner = new MigrationRunner(Database::connect());

            $migrations = $migrationRunner->status();

            $pendingCount = count(array_filter(
                $migrations,
                static fn(array $migration): bool => !$migration['applied']
            ));

            if ($pendingCount === 0) {
                $_SESSION['database_success'] =
                    'Es sind keine ausstehenden Migrationen vorhanden.';

                $this->redirectToDatabase();
            }

            // Vor den Migrationen eine separate Migrationssicherung erstellen.
            $backupService = new BackupService();
            $backupService->backupBeforeMigration();

            // Ausstehende Migrationen ausführen.
            $executedCount = $migrationRunner->applyPending();

            $_SESSION['database_success'] = sprintf(
                '%d Migration(en) erfolgreich ausgeführt. Die Migrationssicherung wurde erstellt.',
                $executedCount
            );
        } catch (Throwable $exception) {
            $_SESSION['database_error'] =
                'Die Migration konnte nicht ausgeführt werden: '
                . $exception->getMessage();
        }

        $this->redirectToDatabase();
    }

    public function download(): void
    {
        $selection = $_GET['selection'] ?? 'current';

        if (!is_string($selection)) {
            http_response_code(400);
            exit('Ungültige Auswahl.');
        }

        if ($selection === 'current') {
            $this->downloadCurrent();
            return;
        }

        if (!preg_match(
            '/^cweide-\d{4}-\d{2}-\d{2}(?:_migration(?:_\d+)?|_\d{2}-\d{2}-\d{2})?\.db$/',
            $selection
        )) {
            http_response_code(400);
            exit('Ungültige Sicherungsdatei.');
        }

        $this->downloadBackup($selection);
    }

    private function downloadCurrent(): void
    {
        $config = require __DIR__ . '/../../config/config.php';

        $databasePath = $config['database']['path'];

        if (!is_file($databasePath)) {
            http_response_code(404);
            exit('Datenbank nicht gefunden.');
        }

        $temporaryFile = tempnam(
            sys_get_temp_dir(),
            'cweide-download-'
        );

        if ($temporaryFile === false) {
            throw new RuntimeException(
                'Temporäre Datei konnte nicht erstellt werden.'
            );
        }

        $source = null;
        $destination = null;

        try {
            $source = new SQLite3(
                $databasePath,
                SQLITE3_OPEN_READONLY
            );

            $destination = new SQLite3(
                $temporaryFile,
                SQLITE3_OPEN_READWRITE
            );

            if (!$source->backup($destination)) {
                throw new RuntimeException(
                    'Datenbank konnte nicht für den Download erstellt werden.'
                );
            }

            $destination->close();
            $destination = null;

            $source->close();
            $source = null;

            $this->sendFile(
                $temporaryFile,
                'cweide-' . date('Y-m-d_H-i-s') . '.db'
            );
        } finally {
            if ($source !== null) {
                $source->close();
            }

            if ($destination !== null) {
                $destination->close();
            }

            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    private function downloadBackup(string $filename): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        $backupDirectory = $config['database']['backup_directory'];

        $path = $backupDirectory . '/' . $filename;

        if (!is_file($path)) {
            http_response_code(404);
            exit('Sicherung nicht gefunden.');
        }

        $this->sendFile($path, $filename);
    }

    private function sendFile(string $path, string $filename): void
    {
        header('Content-Type: application/octet-stream');
        header(
            'Content-Disposition: attachment; filename="' . $filename . '"'
        );
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');

        readfile($path);
    }

    private function redirectToDatabase(): void
    {
        header('Location: /database');
        exit;
    }
}
