<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Unit;
use PDO;

class UnitRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Gibt alle Einheiten zurück.
     *
     * @return Unit[]
     */
    public function findAll(): array
    {
        $statement = $this->db->query(
            'SELECT * FROM Unit ORDER BY Tag'
        );

        $units = [];

        while ($row = $statement->fetch()) {
            $units[] = Unit::fromArray($row);
        }

        return $units;
    }

    /**
     * Sucht eine Einheit anhand ihrer ID.
     */
    public function findById(int $id): ?Unit
    {
        $statement = $this->db->prepare(
            'SELECT * FROM Unit WHERE Id = :id'
        );

        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row ? Unit::fromArray($row) : null;
    }

    /**
     * Gibt alle Einheiten einer bestimmten Tierart zurück.
     */
    public function findByKind(int $kind): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM Unit WHERE Kind = :kind ORDER BY Tag'
        );

        $statement->execute(['kind' => $kind]);

        $units = [];

        while ($row = $statement->fetch()) {
            $units[] = Unit::fromArray($row);
        }

        return $units;
    }

    /**
     * Erstellt eine neue Einheit.
     */
    public function create(Unit $unit): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO Unit (
                Tag,
                Kind,
                Description,
                BirthDate,
                CreationDate
            ) VALUES (
                :tag,
                :kind,
                :description,
                :birthDate,
                :creationDate
            )'
        );

        $statement->execute([
            'tag' => $unit->tag,
            'kind' => $unit->kind,
            'description' => $unit->description,
            'birthDate' => $unit->birthDate,
            'creationDate' => $unit->creationDate,
        ]);

        Database::markDataChanged($this->db);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Aktualisiert eine bestehende Einheit.
     */
    public function update(Unit $unit): void
    {
        $statement = $this->db->prepare(
            'UPDATE Unit SET
                Tag = :tag,
                Kind = :kind,
                Description = :description,
                BirthDate = :birthDate
            WHERE Id = :id'
        );

        $statement->execute([
            'tag' => $unit->tag,
            'kind' => $unit->kind,
            'description' => $unit->description,
            'birthDate' => $unit->birthDate,
            'id' => $unit->id,
        ]);

        if ($statement->rowCount() > 0) {
            Database::markDataChanged($this->db);
        }
    }

    /**
     * Löscht eine Einheit anhand ihrer ID.
     */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM Unit WHERE Id = :id'
        );

        $statement->execute(['id' => $id]);

        if ($statement->rowCount() > 0) {
            Database::markDataChanged($this->db);
        }
    }

    public function findAllWithCurrentField(): array
    {
        $sql = '
            SELECT
                u.Id,
                u.Tag,
                u.Kind,
                a.FieldID AS FieldId,
                f.Number AS FieldNumber
            FROM Unit u
            LEFT JOIN Assignment a
                ON a.Id = (
                    SELECT a2.Id
                    FROM Assignment a2
                    WHERE a2.UnitID = u.Id
                    AND a2.StartDate <= date("now")
                    AND (
                        a2.EndDate IS NULL
                        OR a2.EndDate >= date("now")
                    )
                    ORDER BY a2.StartDate DESC, a2.Id DESC
                    LIMIT 1
                )
            LEFT JOIN Field f
                ON f.Id = a.FieldID
            ORDER BY
                CASE WHEN f.Number IS NULL THEN 1 ELSE 0 END,
                f.Number,
                u.Tag
        ';

        return $this->db->query($sql)->fetchAll();
    }
}