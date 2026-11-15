<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

class MigrationRunner
{
    private PDO $pdo;
    private string $migrationDirectory;

    public function __construct(PDO $pdo, ?string $migrationDirectory = null)
    {
        $this->pdo = $pdo;
        $this->migrationDirectory = $migrationDirectory
            ?? __DIR__ . '/../../database/migrations';
    }

    /**
     * Gibt alle Migrationen mit ihrem Ausführungsstatus zurück.
     *
     * @return array<int, array{
     *     version: string,
     *     filename: string,
     *     applied: bool,
     *     applied_at: ?string
     * }>
     */
    public function status(): array
    {
        $files = $this->getMigrationFiles();

        if (!$this->trackingTableExists()) {
            return array_map(
                static fn(string $filename): array => [
                    'version' => substr($filename, 0, 14),
                    'filename' => $filename,
                    'applied' => false,
                    'applied_at' => null,
                ],
                $files
            );
        }

        $statement = $this->pdo->query(
            'SELECT version, filename, applied_at FROM schema_migrations'
        );

        $appliedMigrations = [];

        foreach ($statement->fetchAll() as $migration) {
            $appliedMigrations[$migration['version']] = $migration;
        }

        $result = [];

        foreach ($files as $filename) {
            $version = substr($filename, 0, 14);
            $applied = $appliedMigrations[$version] ?? null;

            $result[] = [
                'version' => $version,
                'filename' => $filename,
                'applied' => $applied !== null,
                'applied_at' => $applied['applied_at'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Führt alle noch nicht ausgeführten Migrationen aus.
     *
     * @return int Anzahl ausgeführter Migrationen
     */
    public function applyPending(): int
    {
        $this->createTrackingTable();

        $pendingMigrations = array_filter(
            $this->status(),
            static fn(array $migration): bool => !$migration['applied']
        );

        $count = 0;

        foreach ($pendingMigrations as $migration) {
            $path = $this->migrationDirectory . '/' . $migration['filename'];

            $sql = file_get_contents($path);

            if ($sql === false) {
                throw new RuntimeException(
                    'Migration konnte nicht gelesen werden: '
                    . $migration['filename']
                );
            }

            try {
                $this->pdo->beginTransaction();

                $this->pdo->exec($sql);

                $statement = $this->pdo->prepare(
                    "INSERT INTO schema_migrations
                        (version, filename, applied_at)
                    VALUES
                        (:version, :filename, datetime('now', 'localtime'))"
                );

                $statement->execute([
                    'version' => $migration['version'],
                    'filename' => $migration['filename'],
                ]);

                $this->pdo->commit();

                $count++;
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw new RuntimeException(
                    'Fehler bei Migration '
                    . $migration['filename']
                    . ': '
                    . $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }

        return $count;
    }

    /**
     * Liest und validiert die vorhandenen Migrationsdateien.
     *
     * @return string[]
     */
    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationDirectory)) {
            return [];
        }

        $files = glob($this->migrationDirectory . '/*.sql') ?: [];

        $filenames = array_map(
            static fn(string $file): string => basename($file),
            $files
        );

        sort($filenames, SORT_STRING);

        $versions = [];

        foreach ($filenames as $filename) {
            if (!preg_match(
                '/^(\d{14})_[a-zA-Z0-9_-]+\.sql$/',
                $filename,
                $matches
            )) {
                throw new RuntimeException(
                    'Ungültiger Name einer Migrationsdatei: ' . $filename
                );
            }

            $version = $matches[1];

            if (isset($versions[$version])) {
                throw new RuntimeException(
                    'Doppelte Migrationsversion: ' . $version
                );
            }

            $versions[$version] = true;
        }

        return $filenames;
    }

    private function trackingTableExists(): bool
    {
        $statement = $this->pdo->query(
            "SELECT name
            FROM sqlite_master
            WHERE type = 'table'
            AND name = 'schema_migrations'"
        );

        return $statement->fetchColumn() !== false;
    }

    private function createTrackingTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS schema_migrations (
                version TEXT PRIMARY KEY,
                filename TEXT NOT NULL,
                applied_at TEXT NOT NULL
            )
        ");
    }
}