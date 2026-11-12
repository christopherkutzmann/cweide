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
     * Gibt alle Beweidungen inklusive Flächen- und Tierinformationen zurück.
     *
     * Optional kann nach einem Tier gefiltert werden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithDetails(?int $unitId = null): array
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
        ';

        if ($unitId !== null) {
            $sql .= ' WHERE a.UnitID = :unitId';
        }

        $sql .= ' ORDER BY a.StartDate';

        $statement = $this->db->prepare($sql);

        if ($unitId !== null) {
            $statement->execute(['unitId' => $unitId]);
        } else {
            $statement->execute();
        }

        return $statement->fetchAll();
    }

    /**
     * Gibt Belegungen inklusive Tierdaten für einen Auswertungszeitraum zurück.
     *
     * Optional kann nach einer bestimmten Weide gefiltert werden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findForAnalysis(
        ?int $fieldId = null,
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
            WHERE 1 = 1
        ';

        $params = [
            'effectiveEndDate' => $filterEndDate
                ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ];

        if ($fieldId !== null) {
            $sql .= ' AND a.FieldID = :fieldId';
            $params['fieldId'] = $fieldId;
        }

        if ($filterStartDate !== null) {
            $sql .= '
                AND (a.EndDate IS NULL OR a.EndDate >= :filterStartDate)
            ';
            $params['filterStartDate'] = $filterStartDate;
        }

        if ($filterEndDate !== null) {
            $sql .= ' AND a.StartDate <= :filterEndDate';
            $params['filterEndDate'] = $filterEndDate;
        }

        $sql .= ' ORDER BY a.StartDate';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * Erstellt eine neue Beweidung.
     */
    public function create(Assignment $assignment): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO Assignment (
                FieldID,
                UnitID,
                Description,
                CreationDate,
                StartDate,
                EndDate
            ) VALUES (
                :fieldId,
                :unitId,
                :description,
                :creationDate,
                :startDate,
                :endDate
            )'
        );

        $statement->execute([
            'fieldId' => $assignment->fieldId,
            'unitId' => $assignment->unitId,
            'description' => $assignment->description,
            'creationDate' => $assignment->creationDate,
            'startDate' => $assignment->startDate,
            'endDate' => $assignment->endDate,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Erstellt Beweidungen für mehrere Tiere gemeinsam.
     *
     * Beendet zunächst deren bisherige offene Beweidungen.
     */
    public function createForUnits(
        int $fieldId,
        array $unitIds,
        string $startDate,
        ?string $endDate,
        ?string $description
    ): void {
        $this->db->beginTransaction();

        try {
            $closeStatement = $this->db->prepare(
                'UPDATE Assignment
                SET EndDate = :endDate
                WHERE UnitID = :unitId
                AND EndDate IS NULL'
            );

            $insertStatement = $this->db->prepare(
                'INSERT INTO Assignment (
                    FieldID,
                    UnitID,
                    Description,
                    CreationDate,
                    StartDate,
                    EndDate
                ) VALUES (
                    :fieldId,
                    :unitId,
                    :description,
                    :creationDate,
                    :startDate,
                    :endDate
                )'
            );

            foreach ($unitIds as $unitId) {
                $closeStatement->execute([
                    'endDate' => $startDate,
                    'unitId' => $unitId,
                ]);

                $insertStatement->execute([
                    'fieldId' => $fieldId,
                    'unitId' => $unitId,
                    'description' => $description,
                    'creationDate' => date('Y-m-d'),
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * Gibt eine Beweidung inklusive Weide- und Tierinformationen zurück.
     */
    public function findByIdWithDetails(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT
                a.*,
                f.Number AS FieldNumber,
                f.Description AS FieldDescription,
                u.Tag AS UnitTag,
                u.Kind AS UnitKind,
                u.Description AS UnitDescription,
                u.BirthDate AS UnitBirthDate
            FROM Assignment a
            INNER JOIN Field f ON f.Id = a.FieldID
            INNER JOIN Unit u ON u.Id = a.UnitID
            WHERE a.Id = :id'
        );

        $statement->execute(['id' => $id]);

        $result = $statement->fetch();

        return $result ?: null;
    }

    public function update(
        int $id,
        int $fieldId,
        int $unitId,
        string $startDate,
        ?string $endDate,
        ?string $description
    ): void {
        $statement = $this->db->prepare(
            'UPDATE Assignment
            SET
                FieldID = :fieldId,
                UnitID = :unitId,
                StartDate = :startDate,
                EndDate = :endDate,
                Description = :description
            WHERE Id = :id'
        );

        $statement->execute([
            'id' => $id,
            'fieldId' => $fieldId,
            'unitId' => $unitId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'description' => $description
        ]);
    }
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
     * Gibt alle Beweidungen inklusive Flächen- und Tierinformationen zurück.
     *
     * Optional kann nach einem Tier gefiltert werden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithDetails(?int $unitId = null): array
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
        ';

        if ($unitId !== null) {
            $sql .= ' WHERE a.UnitID = :unitId';
        }

        $sql .= ' ORDER BY a.StartDate';

        $statement = $this->db->prepare($sql);

        if ($unitId !== null) {
            $statement->execute(['unitId' => $unitId]);
        } else {
            $statement->execute();
        }

        return $statement->fetchAll();
    }

    /**
     * Gibt Belegungen inklusive Tierdaten für einen Auswertungszeitraum zurück.
     *
     * Optional kann nach einer bestimmten Weide gefiltert werden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findForAnalysis(
        ?int $fieldId = null,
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
            WHERE 1 = 1
        ';

        $params = [
            'effectiveEndDate' => $filterEndDate
                ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ];

        if ($fieldId !== null) {
            $sql .= ' AND a.FieldID = :fieldId';
            $params['fieldId'] = $fieldId;
        }

        if ($filterStartDate !== null) {
            $sql .= '
                AND (a.EndDate IS NULL OR a.EndDate >= :filterStartDate)
            ';
            $params['filterStartDate'] = $filterStartDate;
        }

        if ($filterEndDate !== null) {
            $sql .= ' AND a.StartDate <= :filterEndDate';
            $params['filterEndDate'] = $filterEndDate;
        }

        $sql .= ' ORDER BY a.StartDate';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * Erstellt eine neue Beweidung.
     */
    public function create(Assignment $assignment): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO Assignment (
                FieldID,
                UnitID,
                Description,
                CreationDate,
                StartDate,
                EndDate
            ) VALUES (
                :fieldId,
                :unitId,
                :description,
                :creationDate,
                :startDate,
                :endDate
            )'
        );

        $statement->execute([
            'fieldId' => $assignment->fieldId,
            'unitId' => $assignment->unitId,
            'description' => $assignment->description,
            'creationDate' => $assignment->creationDate,
            'startDate' => $assignment->startDate,
            'endDate' => $assignment->endDate,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Erstellt Beweidungen für mehrere Tiere gemeinsam.
     *
     * Beendet zunächst deren bisherige offene Beweidungen.
     */
    public function createForUnits(
        int $fieldId,
        array $unitIds,
        string $startDate,
        ?string $endDate,
        ?string $description
    ): void {
        $this->db->beginTransaction();

        try {
            $closeStatement = $this->db->prepare(
                'UPDATE Assignment
                SET EndDate = :endDate
                WHERE UnitID = :unitId
                AND EndDate IS NULL'
            );

            $insertStatement = $this->db->prepare(
                'INSERT INTO Assignment (
                    FieldID,
                    UnitID,
                    Description,
                    CreationDate,
                    StartDate,
                    EndDate
                ) VALUES (
                    :fieldId,
                    :unitId,
                    :description,
                    :creationDate,
                    :startDate,
                    :endDate
                )'
            );

            foreach ($unitIds as $unitId) {
                $closeStatement->execute([
                    'endDate' => $startDate,
                    'unitId' => $unitId,
                ]);

                $insertStatement->execute([
                    'fieldId' => $fieldId,
                    'unitId' => $unitId,
                    'description' => $description,
                    'creationDate' => date('Y-m-d'),
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * Gibt eine Beweidung inklusive Weide- und Tierinformationen zurück.
     */
    public function findByIdWithDetails(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT
                a.*,
                f.Number AS FieldNumber,
                f.Description AS FieldDescription,
                u.Tag AS UnitTag,
                u.Kind AS UnitKind,
                u.Description AS UnitDescription,
                u.BirthDate AS UnitBirthDate
            FROM Assignment a
            INNER JOIN Field f ON f.Id = a.FieldID
            INNER JOIN Unit u ON u.Id = a.UnitID
            WHERE a.Id = :id'
        );

        $statement->execute(['id' => $id]);

        $result = $statement->fetch();

        return $result ?: null;
    }

    public function update(
        int $id,
        int $fieldId,
        int $unitId,
        string $startDate,
        ?string $endDate,
        ?string $description
    ): void {
        $statement = $this->db->prepare(
            'UPDATE Assignment
            SET
                FieldID = :fieldId,
                UnitID = :unitId,
                StartDate = :startDate,
                EndDate = :endDate,
                Description = :description
            WHERE Id = :id'
        );

        $statement->execute([
            'id' => $id,
            'fieldId' => $fieldId,
            'unitId' => $unitId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'description' => $description
        ]);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM Assignment WHERE Id = :id'
        );

        $statement->execute(['id' => $id]);
    }

     /**
     * Gibt eine paginierte Liste von Beweidungen inklusive Weide- und Tierinformationen zurück.
     *
     * Unterstützt Suche, Sortierung und optionalen Tierfilter.
     *
     * @return array{
     *     assignments: array<int, array<string, mixed>>,
     *     total: int
     * }
     */
    public function findPageWithDetails(
        ?int $unitId = null,
        string $search = '',
        string $sortBy = 'startDate',
        string $sortDirection = 'asc',
        int $page = 1,
        int $perPage = 25
    ): array {
        // Erlaubte Sortierspalten (Whitelist gegen SQL-Injection).
        $sortColumns = [
            'field' => 'f.Number COLLATE NOCASE',
            'unit' => 'u.Tag COLLATE NOCASE',
            'description' => 'a.Description COLLATE NOCASE',
            'startDate' => 'a.StartDate',
            'endDate' => 'a.EndDate',
            'creationDate' => 'a.CreationDate',
        ];

        if (!isset($sortColumns[$sortBy])) {
            $sortBy = 'startDate';
        }

        $sortDirection = strtolower($sortDirection) === 'desc'
            ? 'DESC'
            : 'ASC';

        // Nur vorgesehene Seitengrößen zulassen.
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        // Gemeinsame Filterbedingungen für Daten und Gesamtzahl.
        $where = [];
        $params = [];

        if ($unitId !== null) {
            $where[] = 'a.UnitID = :unitId';
            $params['unitId'] = $unitId;
        }

        $search = trim($search);

        if ($search !== '') {
            $where[] = '(
                f.Number LIKE :searchFieldNumber
                OR f.Description LIKE :searchFieldDescription
                OR u.Tag LIKE :searchUnitTag
                OR a.Description LIKE :searchAssignmentDescription
            )';

            $searchValue = '%' . $search . '%';

            $params['searchFieldNumber'] = $searchValue;
            $params['searchFieldDescription'] = $searchValue;
            $params['searchUnitTag'] = $searchValue;
            $params['searchAssignmentDescription'] = $searchValue;
        }

        $whereSql = '';

        if ($where !== []) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        // Gesamtzahl der Treffer ermitteln.
        $countSql = '
            SELECT COUNT(*)
            FROM Assignment a
            INNER JOIN Field f ON f.Id = a.FieldID
            INNER JOIN Unit u ON u.Id = a.UnitID
            ' . $whereSql;

        $countStatement = $this->db->prepare($countSql);
        $countStatement->execute($params);

        $total = (int) $countStatement->fetchColumn();

        // Gewünschte Datensätze der aktuellen Seite laden.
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
            ' . $whereSql . '
            ORDER BY ' . $sortColumns[$sortBy] . ' ' . $sortDirection . '
            LIMIT :limit OFFSET :offset
        ';

        $statement = $this->db->prepare($sql);

        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);

        $statement->execute();

        return [
            'assignments' => $statement->fetchAll(),
            'total' => $total,
        ];
    }
}
    public function delete(int $id): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM Assignment WHERE Id = :id'
        );

        $statement->execute(['id' => $id]);
    }

     /**
     * Gibt eine paginierte Liste von Beweidungen inklusive Weide- und Tierinformationen zurück.
     *
     * Unterstützt Suche, Sortierung und optionalen Tierfilter.
     *
     * @return array{
     *     assignments: array<int, array<string, mixed>>,
     *     total: int
     * }
     */
    public function findPageWithDetails(
        ?int $unitId = null,
        string $search = '',
        string $sortBy = 'startDate',
        string $sortDirection = 'asc',
        int $page = 1,
        int $perPage = 25
    ): array {
        // Erlaubte Sortierspalten (Whitelist gegen SQL-Injection).
        $sortColumns = [
            'field' => 'f.Number COLLATE NOCASE',
            'unit' => 'u.Tag COLLATE NOCASE',
            'description' => 'a.Description COLLATE NOCASE',
            'startDate' => 'a.StartDate',
            'endDate' => 'a.EndDate',
            'creationDate' => 'a.CreationDate',
        ];

        if (!isset($sortColumns[$sortBy])) {
            $sortBy = 'startDate';
        }

        $sortDirection = strtolower($sortDirection) === 'desc'
            ? 'DESC'
            : 'ASC';

        // Nur vorgesehene Seitengrößen zulassen.
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        // Gemeinsame Filterbedingungen für Daten und Gesamtzahl.
        $where = [];
        $params = [];

        if ($unitId !== null) {
            $where[] = 'a.UnitID = :unitId';
            $params['unitId'] = $unitId;
        }

        $search = trim($search);

        if ($search !== '') {
            $where[] = '(
                f.Number LIKE :searchFieldNumber
                OR f.Description LIKE :searchFieldDescription
                OR u.Tag LIKE :searchUnitTag
                OR a.Description LIKE :searchAssignmentDescription
            )';

            $searchValue = '%' . $search . '%';

            $params['searchFieldNumber'] = $searchValue;
            $params['searchFieldDescription'] = $searchValue;
            $params['searchUnitTag'] = $searchValue;
            $params['searchAssignmentDescription'] = $searchValue;
        }

        $whereSql = '';

        if ($where !== []) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        // Gesamtzahl der Treffer ermitteln.
        $countSql = '
            SELECT COUNT(*)
            FROM Assignment a
            INNER JOIN Field f ON f.Id = a.FieldID
            INNER JOIN Unit u ON u.Id = a.UnitID
            ' . $whereSql;

        $countStatement = $this->db->prepare($countSql);
        $countStatement->execute($params);

        $total = (int) $countStatement->fetchColumn();

        // Gewünschte Datensätze der aktuellen Seite laden.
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
            ' . $whereSql . '
            ORDER BY ' . $sortColumns[$sortBy] . ' ' . $sortDirection . '
            LIMIT :limit OFFSET :offset
        ';

        $statement = $this->db->prepare($sql);

        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);

        $statement->execute();

        return [
            'assignments' => $statement->fetchAll(),
            'total' => $total,
        ];
    }
}