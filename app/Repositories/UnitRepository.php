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
}