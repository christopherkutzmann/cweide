<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use SQLite3;

class BackupService
{
    private string $databasePath;
    private string $backupDirectory;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';

        $this->databasePath = $config['database']['path'];
        $this->backupDirectory = __DIR__ . '/../../storage/backups';
    }

    /**
     * Erstellt nur dann eine Sicherung, wenn sich die Datenbank
     * gegenüber dem letzten Sicherungsstand verändert hat.
     *
     * @return bool True, wenn eine Sicherung erstellt oder aktualisiert wurde.
     */
    public function backupIfChanged(): bool
    {
        if (!extension_loaded('sqlite3')) {
            throw new RuntimeException('Die SQLite3-Erweiterung ist nicht verfügbar.');
        }

        if (!is_file($this->databasePath)) {
            throw new RuntimeException('Die Datenbankdatei wurde nicht gefunden.');
        }

        if (!is_dir($this->backupDirectory)
            && !mkdir($this->backupDirectory, 0700, true)
            && !is_dir($this->backupDirectory)
        ) {
            throw new RuntimeException('Das Backup-Verzeichnis konnte nicht erstellt werden.');
        }

        $lockFile = $this->backupDirectory . '/backup.lock';
        $lock = fopen($lockFile, 'c');

        if ($lock === false) {
            throw new RuntimeException('Die Backup-Sperrdatei konnte nicht geöffnet werden.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Die Backup-Sperre konnte nicht gesetzt werden.');
            }

            return $this->performBackup();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function performBackup(): bool
    {
        $today = date('Y-m-d');

        $backupFile = $this->backupDirectory
            . '/CWeide-' . $today . '.db';

        $temporaryFile = tempnam($this->backupDirectory, 'backup-');

        if ($temporaryFile === false) {
            throw new RuntimeException('Temporäre Backup-Datei konnte nicht erstellt werden.');
        }

        $source = null;
        $destination = null;

        try {
            $source = new SQLite3(
                $this->databasePath,
                SQLITE3_OPEN_READONLY
            );

            $destination = new SQLite3(
                $temporaryFile,
                SQLITE3_OPEN_READWRITE
            );

            if (!$source->backup($destination)) {
                throw new RuntimeException('SQLite-Datenbank konnte nicht gesichert werden.');
            }

            $destination->close();
            $destination = null;

            $source->close();
            $source = null;

            $currentChecksum = hash_file('sha256', $temporaryFile);

            if ($currentChecksum === false) {
                throw new RuntimeException('Prüfsumme der aktuellen Datenbank konnte nicht berechnet werden.');
            }

            $latestBackup = $this->findLatestBackup();

            if ($latestBackup !== null) {
                $latestChecksum = hash_file('sha256', $latestBackup);

                if ($latestChecksum === false) {
                    throw new RuntimeException('Prüfsumme der letzten Sicherung konnte nicht berechnet werden.');
                }

                if (hash_equals($latestChecksum, $currentChecksum)) {
                    return false;
                }
            }

            if (!rename($temporaryFile, $backupFile)) {
                throw new RuntimeException('Die Sicherungsdatei konnte nicht gespeichert werden.');
            }

            $this->removeOldBackups();

            return true;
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

    private function findLatestBackup(): ?string
    {
        $files = glob($this->backupDirectory . '/CWeide-????-??-??.db') ?: [];

        if ($files === []) {
            return null;
        }

        rsort($files, SORT_STRING);

        return $files[0];
    }

    private function removeOldBackups(): void
    {
        $files = glob($this->backupDirectory . '/CWeide-????-??-??.db') ?: [];

        rsort($files, SORT_STRING);

        foreach (array_slice($files, 10) as $file) {
            unlink($file);
        }
    }
}
