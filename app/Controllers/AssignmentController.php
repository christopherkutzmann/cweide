<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AssignmentRepository;
use App\Repositories\FieldRepository;
use App\Repositories\UnitRepository;

class AssignmentController
{
    private AssignmentRepository $assignments;
    private FieldRepository $fields;
    private UnitRepository $units;

    public function __construct()
    {
        $this->assignments = new AssignmentRepository();
        $this->fields = new FieldRepository();
        $this->units = new UnitRepository();
    }

    public function index(): void
    {
        // Tierfilter
        $unitIdValue = $_GET['unitId'] ?? '';

        $unitId = null;

        if ($unitIdValue !== '') {
            $unitId = filter_var($unitIdValue, FILTER_VALIDATE_INT);

            if (
                $unitId === false ||
                $unitId <= 0 ||
                $this->units->findById($unitId) === null
            ) {
                http_response_code(404);
                echo 'Tier nicht gefunden.';
                return;
            }
        }

        // Suchbegriff
        $search = trim($_GET['search'] ?? '');

        // Sortierung
        $sortBy = $_GET['sort'] ?? 'startDate';

        $allowedSortColumns = [
            'field',
            'unit',
            'description',
            'startDate',
            'endDate',
            'creationDate',
        ];

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'startDate';
        }

        $sortDirection = strtolower($_GET['direction'] ?? 'desc');

        if (!in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'desc';
        }

        // Seitengröße
        $perPage = filter_var(
            $_GET['perPage'] ?? 25,
            FILTER_VALIDATE_INT
        );

        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        // Aktuelle Seite
        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if ($page === false || $page === null || $page < 1) {
            $page = 1;
        }

        // Daten laden
        $result = $this->assignments->findPageWithDetails(
            unitId: $unitId,
            search: $search,
            sortBy: $sortBy,
            sortDirection: $sortDirection,
            page: $page,
            perPage: $perPage
        );

        $assignments = $result['assignments'];
        $total = $result['total'];

        // Seiten berechnen
        $totalPages = max(1, (int) ceil($total / $perPage));

        // Falls die angeforderte Seite nicht mehr existiert
        if ($page > $totalPages) {
            $page = $totalPages;

            $result = $this->assignments->findPageWithDetails(
                unitId: $unitId,
                search: $search,
                sortBy: $sortBy,
                sortDirection: $sortDirection,
                page: $page,
                perPage: $perPage
            );

            $assignments = $result['assignments'];
        }

        require __DIR__ . '/../Views/Assignment/index.php';
    }

    public function create(): void
    {
        $fields = $this->fields->findActive();
        $units = $this->units->findAllWithCurrentField();

        require __DIR__ . '/../Views/Assignment/create.php';
    }

    public function store(): void
    {
        $fieldId = filter_input(INPUT_POST, 'fieldId', FILTER_VALIDATE_INT);

        $unitIds = $_POST['unitIds'] ?? [];

        $startDate = trim($_POST['startDate'] ?? '');
        $endDate = trim($_POST['endDate'] ?? '');
        $description = trim($_POST['description'] ?? '');

        // Grundlegende Eingaben prüfen
        if (
            $fieldId === false || $fieldId === null || $fieldId <= 0 ||
            !is_array($unitIds) ||
            count($unitIds) === 0 ||
            $startDate === ''
        ) {
            http_response_code(400);
            echo 'Bitte Weide, mindestens ein Tier und Aufweidungsdatum angeben.';
            return;
        }

        // Tier-IDs validieren
        $unitIds = array_unique(array_map('intval', $unitIds));

        if (in_array(0, $unitIds, true) || min($unitIds) < 1) {
            http_response_code(400);
            echo 'Ungültige Tierauswahl.';
            return;
        }

        // Weide prüfen
        if ($this->fields->findById($fieldId) === null) {
            http_response_code(400);
            echo 'Die ausgewählte Weide existiert nicht.';
            return;
        }

        // Alle Tiere prüfen
        foreach ($unitIds as $unitId) {
            if ($this->units->findById($unitId) === null) {
                http_response_code(400);
                echo 'Ein ausgewähltes Tier existiert nicht.';
                return;
            }
        }

        // Datumsangaben prüfen
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
        $end = $endDate !== ''
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $endDate)
            : null;

        if (
            $start === false ||
            $start->format('Y-m-d') !== $startDate ||
            ($endDate !== '' && (
                $end === false ||
                $end->format('Y-m-d') !== $endDate ||
                $endDate < $startDate
            ))
        ) {
            http_response_code(400);
            echo 'Bitte gültige Auf- und Abweidedaten angeben.';
            return;
        }

        // Beweidungen für alle ausgewählten Tiere speichern
        $this->assignments->createForUnits(
            fieldId: $fieldId,
            unitIds: $unitIds,
            startDate: $startDate,
            endDate: $endDate !== '' ? $endDate : null,
            description: $description !== '' ? $description : null
        );

        header('Location: /assignment');
        exit;
    }

    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Beweidungs-ID.';
            return;
        }

        $assignment = $this->assignments->findByIdWithDetails($id);

        if ($assignment === null) {
            http_response_code(404);
            echo 'Beweidung nicht gefunden.';
            return;
        }

        require __DIR__ . '/../Views/Assignment/details.php';
    }

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Beweidungs-ID.';
            return;
        }

        $assignment = $this->assignments->findByIdWithDetails($id);

        if ($assignment === null) {
            http_response_code(404);
            echo 'Beweidung nicht gefunden.';
            return;
        }

        $fields = $this->fields->findActive();
        $units = $this->units->findAll();

        require __DIR__ . '/../Views/Assignment/edit.php';
    }

    public function update(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $fieldId = filter_input(INPUT_POST, 'fieldId', FILTER_VALIDATE_INT);
        $unitId = filter_input(INPUT_POST, 'unitId', FILTER_VALIDATE_INT);

        $startDate = trim($_POST['startDate'] ?? '');
        $endDate = trim($_POST['endDate'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (
            $id === false || $id === null || $id <= 0 ||
            $fieldId === false || $fieldId === null || $fieldId <= 0 ||
            $unitId === false || $unitId === null || $unitId <= 0
        ) {
            http_response_code(400);
            echo 'Ungültige Beweidungsdaten.';
            return;
        }

        if (
            $this->assignments->findByIdWithDetails($id) === null ||
            $this->fields->findById($fieldId) === null ||
            $this->units->findById($unitId) === null
        ) {
            http_response_code(404);
            echo 'Beweidung, Weide oder Tier nicht gefunden.';
            return;
        }

        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
        $end = $endDate !== ''
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $endDate)
            : null;

        if (
            $start === false ||
            $start->format('Y-m-d') !== $startDate ||
            ($endDate !== '' && (
                $end === false ||
                $end->format('Y-m-d') !== $endDate ||
                $endDate < $startDate
            ))
        ) {
            http_response_code(400);
            echo 'Bitte gültige Auf- und Abweidedaten angeben.';
            return;
        }

        $this->assignments->update(
            id: $id,
            fieldId: $fieldId,
            unitId: $unitId,
            startDate: $startDate,
            endDate: $endDate !== '' ? $endDate : null,
            description: $description !== '' ? $description : null
        );

        header('Location: /assignment');
        exit;
    }

    public function delete(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Beweidungs-ID.';
            return;
        }

        if ($this->assignments->findByIdWithDetails($id) === null) {
            http_response_code(404);
            echo 'Beweidung nicht gefunden.';
            return;
        }

        $this->assignments->delete($id);

        header('Location: /assignment');
        exit;
    }
}
