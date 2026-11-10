<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Assignment;
use PDO;

class AssignmentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Gibt alle Belegungen zurück.
     *
     * @return Assignment[]
     */
    public function findAll(): array
    {
        $statement = $this->db->query(
            'SELECT * FROM Assignment ORDER BY StartDate'
        );

        $assignments = [];

        while ($row = $statement->fetch()) {
            $assignments[] = Assignment::fromArray($row);
        }

        return $assignments;
    }

    /**
     * Gibt alle Belegungen einer Fläche zurück.
     *
     * @return Assignment[]
     */
    public function findByFieldId(int $fieldId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM Assignment
             WHERE FieldID = :fieldId
             ORDER BY StartDate'
        );

        $statement->execute(['fieldId' => $fieldId]);

        $assignments = [];

        while ($row = $statement->fetch()) {
            $assignments[] = Assignment::fromArray($row);
        }

        return $assignments;
    }

    /**
     * Gibt Belegungen inklusive Flächen- und Tierinformationen zurück.
     */
    public function findAllWithDetails(): array
    {
        $sql = '
            SELECT
                a.Id,
                a.FieldID,
                a.UnitID,
                a.Description,
                a.CreationDate,
                a.StartDate,
                a.EndDate,
                f.Number AS FieldNumber,
                f.Description AS FieldDescription,
                f.Area AS FieldArea,
                u.Tag AS UnitTag,
                u.Kind AS UnitKind,
                u.BirthDate AS UnitBirthDate
            FROM Assignment a
            INNER JOIN Field f ON f.Id = a.FieldID
            INNER JOIN Unit u ON u.Id = a.UnitID
            ORDER BY a.StartDate
        ';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Gibt alle Belegungen einer Fläche inklusive Tierdaten
     * für einen bestimmten Auswertungszeitraum zurück.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findForAnalysis(
        int $fieldId,
        ?string $filterStartDate = null,
        ?string $filterEndDate = null
    ): array {
        $sql = '
            SELECT
                a.Id,
                a.FieldID,
                a.UnitID,
                a.StartDate,
                COALESCE(a.EndDate, :effectiveEndDate) AS EndDate,
                u.Tag AS UnitTag,
                u.Kind AS UnitKind,
                u.BirthDate AS UnitBirthDate
            FROM Assignment a
            INNER JOIN Unit u ON u.Id = a.UnitID
            WHERE a.FieldID = :fieldId
        ';

        $params = [
            'fieldId' => $fieldId,
            'effectiveEndDate' => $filterEndDate
                ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ];

        if ($filterStartDate !== null) {
            $sql .= '
                AND (a.EndDate IS NULL OR a.EndDate >= :filterStartDate)
            ';
            $params['filterStartDate'] = $filterStartDate;
        }

        if ($filterEndDate !== null) {
            $sql .= '
                AND a.StartDate <= :filterEndDate
            ';
            $params['filterEndDate'] = $filterEndDate;
        }

        $sql .= ' ORDER BY a.StartDate';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }
}