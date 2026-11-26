<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use RuntimeException;
use SQLite3;
use Throwable;

class ApiDatabaseController
{
    public function download(): void
    {
        $config = require __DIR__ . '/../../config/config.php';

        $apiToken = $config['api']['token'] ?? '';

        if (!is_string($apiToken) || $apiToken === '') {
            http_response_code(503);
            echo 'API ist nicht konfiguriert.';
            return;
        }

        $providedToken = $this->getBearerToken();

        if (
            $providedToken === null
            || !hash_equals($apiToken, $providedToken)
        ) {
            http_response_code(401);
            header('WWW-Authenticate: Bearer');
            echo 'Nicht autorisiert.';
            return;
        }

        if (!extension_loaded('sqlite3')) {
            http_response_code(500);
            echo 'SQLite3-Erweiterung ist nicht verfügbar.';
            return;
        }

        $databasePath = $config['database']['path'];

        if (!is_file($databasePath) || !is_readable($databasePath)) {
            http_response_code(500);
            echo 'Datenbank ist nicht verfügbar.';
            return;
        }

        $temporaryFile = tempnam(
            sys_get_temp_dir(),
            'cweide-api-'
        );

        if ($temporaryFile === false) {
            http_response_code(500);
            echo 'Temporäre Datei konnte nicht erstellt werden.';
            return;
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
                    'SQLite-Snapshot konnte nicht erstellt werden.'
                );
            }

            $destination->close();
            $destination = null;

            $source->close();
            $source = null;

            clearstatcache(true, $temporaryFile);

            header('Content-Type: application/vnd.sqlite3');
            header('Content-Disposition: attachment; filename="cweide.db"');
            header('Content-Length: ' . filesize($temporaryFile));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('X-Content-Type-Options: nosniff');

            readfile($temporaryFile);
        } catch (Throwable $exception) {
            error_log(
                'cweide API database download failed: '
                . $exception->getMessage()
            );

            if (!headers_sent()) {
                http_response_code(500);
                header('Cache-Control: no-store');
            }

            echo 'Datenbank konnte nicht bereitgestellt werden.';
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

    private function getBearerToken(): ?string
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!is_string($authorization) || $authorization === '') {
            return null;
        }

        if (
            preg_match(
                '/^Bearer\s+(.+)$/i',
                trim($authorization),
                $matches
            ) !== 1
        ) {
            return null;
        }

        return trim($matches[1]);
    }
}
