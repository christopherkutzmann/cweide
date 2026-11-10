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
}