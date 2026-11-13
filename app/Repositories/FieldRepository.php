<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Field;
use PDO;

class FieldRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Gibt alle Flächen zurück.
     *
     * @return Field[]
     */
    public function findAll(): array
    {
        $statement = $this->db->query(
            'SELECT * FROM Field ORDER BY Number'
        );

        $fields = [];

        while ($row = $statement->fetch()) {
            $fields[] = Field::fromArray($row);
        }

        return $fields;
    }

    public function findActive(): array
    {
        $statement = $this->db->query(
            'SELECT * FROM Field
            WHERE ArchivedDate IS NULL
            ORDER BY Number'
        );

        $fields = [];

        while ($row = $statement->fetch()) {
            $fields[] = Field::fromArray($row);
        }

        return $fields;
    }

    public function findArchived(): array
    {
        $statement = $this->db->query(
            'SELECT * FROM Field
            WHERE ArchivedDate IS NOT NULL
            ORDER BY Number'
        );

        $fields = [];

        while ($row = $statement->fetch()) {
            $fields[] = Field::fromArray($row);
        }

        return $fields;
    }

    /**
     * Sucht eine Fläche anhand ihrer ID.
     */
    public function findById(int $id): ?Field
    {
        $statement = $this->db->prepare(
            'SELECT * FROM Field WHERE Id = :id'
        );

        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row ? Field::fromArray($row) : null;
    }

    public function create(Field $field): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO Field (Number, Description, Area, CreationDate, ArchivedDate)
            VALUES (:number, :description, :area, :creationDate, :archivedDate)'
        );

        $statement->execute([
            'number' => $field->number,
            'description' => $field->description,
            'area' => $field->area,
            'creationDate' => $field->creationDate,
            'archivedDate' => $field->archivedDate,
        ]);

        Database::markDataChanged($this->db);

        return (int) $this->db->lastInsertId();
    }

    public function update(Field $field): void
    {
        $statement = $this->db->prepare(
            'UPDATE Field
            SET Number = :number,
                Description = :description,
                Area = :area,
                ArchivedDate = :archivedDate
            WHERE Id = :id'
        );

        $statement->execute([
            'id' => $field->id,
            'number' => $field->number,
            'description' => $field->description,
            'area' => $field->area,
            'archivedDate' => $field->archivedDate,
        ]);

        if ($statement->rowCount() > 0) {
            Database::markDataChanged($this->db);
        }
    }

    public function setArchivedDate(int $id, ?string $archivedDate): void
    {
        $statement = $this->db->prepare(
            'UPDATE Field
            SET ArchivedDate = :archivedDate
            WHERE Id = :id'
        );

        $statement->execute([
            'id' => $id,
            'archivedDate' => $archivedDate,
        ]);

        if ($statement->rowCount() > 0) {
            Database::markDataChanged($this->db);
        }
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM Field WHERE Id = :id'
        );

        $statement->execute([
            'id' => $id,
        ]);

        if ($statement->rowCount() > 0) {
            Database::markDataChanged($this->db);
        }
    }
}
