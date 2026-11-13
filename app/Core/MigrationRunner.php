<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

class MigrationRunner
{
    private PDO $db;
    private string $migrationDirectory;

    public function __construct(PDO $db, ?string $migrationDirectory = null)
    {
        $this->db = $db;

        $this->migrationDirectory = $migrationDirectory
            ?? __DIR__ . '/../../database/migrations';
    }

    /**
     * Gibt alle Migrationen mit ihrem Ausführungsstatus zurück.
     *
     * @return array<int, array{
     *     filename: string,
     *     version: string,
     *     applied: bool,
     *     applied_at: ?string
     * }>
     */
    public function status(): array
    {
        $files = $this->getMigrationFiles();
        $appliedMigrations = [];

        if ($this->trackingTableExists()) {
            $statement = $this->db->query(
                'SELECT version, applied_at FROM schema_migrations'
            );

            while ($row = $statement->fetch()) {
                $appliedMigrations[$row['version']] = $row['applied_at'];
            }
        }

        $result = [];

        foreach ($files as $file) {
            $version = substr($file, 0, 14);
            $applied = array_key_exists($version, $appliedMigrations);

            $result[] = [
                'filename' => $file,
                'version' => $version,
                'applied' => $applied,
                'applied_at' => $applied
                    ? (string) $appliedMigrations[$version]
                    : null,
            ];
        }

        return $result;
    }

    /**
     * Führt alle noch nicht ausgeführten Migrationen aus.
     *
     * @return string[] Namen der ausgeführten Migrationen
     */
    public function applyPending(): array
    {
        $this->createTrackingTable();

        $pendingMigrations = array_filter(
            $this->status(),
            static fn(array $migration): bool => !$migration['applied']
        );

        $applied = [];

        foreach ($pendingMigrations as $migration) {
            $filename = $migration['filename'];
            $path = $this->migrationDirectory . '/' . $filename;

            $sql = file_get_contents($path);

            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException(
                    'Migration konnte nicht gelesen werden oder ist leer: '
                    . $filename
                );
            }

            $this->db->beginTransaction();

            try {
                $this->db->exec($sql);

                $statement = $this->db->prepare(
                    "INSERT INTO schema_migrations (
                        version,
                        filename,
                        applied_at
                    ) VALUES (
                        :version,
                        :filename,
                        datetime('now', 'localtime')
                    )"
                );

                $statement->execute([
                    'version' => $migration['version'],
                    'filename' => $filename,
                ]);

                $this->db->commit();

                $applied[] = $filename;
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                throw new RuntimeException(
                    'Fehler bei Migration ' . $filename . ': '
                    . $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }

        return $applied;
    }

    /**
     * Liest und sortiert alle SQL-Migrationsdateien.
     *
     * @return string[]
     */
    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationDirectory)) {
            return [];
        }

        $files = glob($this->migrationDirectory . '/*.sql') ?: [];

        $filenames = [];

        foreach ($files as $file) {
            $filename = basename($file);

            if (!preg_match(
                '/^\d{14}_[a-zA-Z0-9_-]+\.sql$/',
                $filename
            )) {
                throw new RuntimeException(
                    'Ungültiger Name einer Migrationsdatei: ' . $filename
                    . '. Erwartet wird beispielsweise '
                    . '20261113102000_create_app_metadata.sql.'
                );
            }

            $filenames[] = $filename;
        }

        sort($filenames, SORT_STRING);

        $versions = [];

        foreach ($filenames as $filename) {
            $version = substr($filename, 0, 14);

            if (in_array($version, $versions, true)) {
                throw new RuntimeException(
                    'Doppelte Migrationsversion gefunden: ' . $version
                );
            }

            $versions[] = $version;
        }

        return $filenames;
    }

    /**
     * Prüft, ob die Protokolltabelle bereits existiert.
     */
    private function trackingTableExists(): bool
    {
        $statement = $this->db->query(
            "SELECT name
            FROM sqlite_master
            WHERE type = 'table'
            AND name = 'schema_migrations'
            LIMIT 1"
        );

        return $statement->fetchColumn() !== false;
    }

    /**
     * Erstellt die Protokolltabelle.
     */
    private function createTrackingTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version TEXT PRIMARY KEY,
                filename TEXT NOT NULL,
                applied_at TEXT NOT NULL
            )'
        );
    }
}