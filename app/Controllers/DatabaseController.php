<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\MigrationRunner;
use RuntimeException;
use SQLite3;
use Throwable;

class DatabaseController
{
    public function index(): void
    {
        $backupDirectory = __DIR__ . '/../../storage/backups';

        $backups = glob($backupDirectory . '/CWeide-*.db') ?: [];

        rsort($backups, SORT_STRING);

        $backups = array_map(
            static function (string $file): string {
                return basename($file);
            },
            $backups
        );

        $runner = new MigrationRunner(Database::connect());

        $migrations = $runner->status();

        $pendingMigrationCount = count(
            array_filter(
                $migrations,
                static fn(array $migration): bool => !$migration['applied']
            )
        );

        $migrationMessage = $_SESSION['database_message'] ?? null;
        $migrationMessageType = $_SESSION['database_message_type'] ?? 'info';

        unset(
            $_SESSION['database_message'],
            $_SESSION['database_message_type']
        );

        require __DIR__ . '/../Views/Database/index.php';
    }

    /**
     * Führt alle ausstehenden Migrationen aus.
     */
    public function migrate(): void
    {
        try {
            $runner = new MigrationRunner(Database::connect());

            $pendingMigrations = array_filter(
                $runner->status(),
                static fn(array $migration): bool => !$migration['applied']
            );

            if ($pendingMigrations === []) {
                $this->setMigrationMessage(
                    'Es sind keine ausstehenden Migrationen vorhanden.',
                    'info'
                );

                $this->redirectToDatabase();
            }

            $backupFilename = $this->createMigrationBackup();

            $applied = $runner->applyPending();

            $this->setMigrationMessage(
                count($applied)
                . ' Migration(en) erfolgreich ausgeführt. '
                . 'Sicherung erstellt: '
                . $backupFilename,
                'success'
            );
        } catch (Throwable $exception) {
            $this->setMigrationMessage(
                'Migration fehlgeschlagen: ' . $exception->getMessage(),
                'danger'
            );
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
            '/^CWeide-\d{4}-\d{2}-\d{2}(?:_\d{2}-\d{2}-\d{2}(?:-\d+)?)?\.db$/',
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
                'CWeide-' . date('Y-m-d_H-i-s') . '.db'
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
        $backupDirectory = __DIR__ . '/../../storage/backups';

        $path = $backupDirectory . '/' . $filename;

        if (!is_file($path)) {
            http_response_code(404);
            exit('Sicherung nicht gefunden.');
        }

        $this->sendFile($path, $filename);
    }

    /**
     * Erstellt eine vollständige Sicherung vor der Migration.
     */
    private function createMigrationBackup(): string
    {
        $config = require __DIR__ . '/../../config/config.php';

        $databasePath = $config['database']['path'];

        if (!is_file($databasePath)) {
            throw new RuntimeException(
                'Die aktuelle Datenbank wurde nicht gefunden.'
            );
        }

        $backupDirectory = __DIR__ . '/../../storage/backups';

        if (
            !is_dir($backupDirectory)
            && !mkdir($backupDirectory, 0750, true)
            && !is_dir($backupDirectory)
        ) {
            throw new RuntimeException(
                'Backup-Verzeichnis konnte nicht erstellt werden.'
            );
        }

        $baseFilename = 'CWeide-' . date('Y-m-d_H-i-s');
        $filename = $baseFilename . '.db';
        $counter = 1;

        while (is_file($backupDirectory . '/' . $filename)) {
            $filename = $baseFilename . '-' . $counter . '.db';
            $counter++;
        }

        $backupPath = $backupDirectory . '/' . $filename;

        $source = null;
        $destination = null;

        try {
            $source = new SQLite3(
                $databasePath,
                SQLITE3_OPEN_READONLY
            );

            $destination = new SQLite3(
                $backupPath,
                SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE
            );

            if (!$source->backup($destination)) {
                throw new RuntimeException(
                    'Die Datenbank-Sicherung konnte nicht erstellt werden.'
                );
            }
        } catch (Throwable $exception) {
            if (is_file($backupPath)) {
                unlink($backupPath);
            }

            throw new RuntimeException(
                'Backup vor der Migration fehlgeschlagen: '
                . $exception->getMessage(),
                0,
                $exception
            );
        } finally {
            if ($source !== null) {
                $source->close();
            }

            if ($destination !== null) {
                $destination->close();
            }
        }

        return $filename;
    }

    private function setMigrationMessage(
        string $message,
        string $type
    ): void {
        $_SESSION['database_message'] = $message;
        $_SESSION['database_message_type'] = $type;
    }

    private function redirectToDatabase(): void
    {
        header('Location: /database');
        exit;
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
}