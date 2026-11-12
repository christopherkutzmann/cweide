<?php

declare(strict_types=1);

namespace App\Controllers;

use RuntimeException;
use SQLite3;

class DatabaseController
{
    public function index(): void
    {
        $backupDirectory = __DIR__ . '/../../storage/backups';

        $backups = glob($backupDirectory . '/CWeide-????-??-??.db') ?: [];

        rsort($backups, SORT_STRING);

        $backups = array_map(
            static function (string $file): string {
                return basename($file);
            },
            $backups
        );

        require __DIR__ . '/../Views/Database/index.php';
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
            '/^CWeide-\d{4}-\d{2}-\d{2}\.db$/',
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