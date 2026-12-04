<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AssignmentRepository;
use App\Repositories\UnitRepository;
use App\Services\GvCalculator;

class UnitController
{
    private UnitRepository $units;

    private AssignmentRepository $assignments;

    public function __construct()
    {
        $this->units = new UnitRepository();
        $this->assignments = new AssignmentRepository();
    }

    public function index(): void
    {
        $units = $this->units->findAll();

        $calculator = new GvCalculator();

        $currentGvByUnit = [];

        foreach ($units as $unit) {
            $currentGvByUnit[$unit->id] = $calculator->calculate(
                $unit->kind,
                $unit->birthDate
            );
        }

        $currentFieldByUnit = $this->assignments
            ->findCurrentFieldByUnits();

        require __DIR__ . '/../Views/Unit/index.php';
    }

    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Tier-ID.';
            return;
        }

        $unit = $this->units->findById($id);

        if ($unit === null) {
            http_response_code(404);
            echo 'Tier nicht gefunden.';
            return;
        }

        $calculator = new GvCalculator();

        $currentGv = $calculator->calculate(
            $unit->kind,
            $unit->birthDate
        );

        require __DIR__ . '/../Views/Unit/details.php';
    }

    public function create(): void
    {
        require __DIR__ . '/../Views/Unit/create.php';
    }

    public function store(): void
    {
        $tag = trim($_POST['tag'] ?? '');
        $kind = filter_input(INPUT_POST, 'kind', FILTER_VALIDATE_INT);
        $description = trim($_POST['description'] ?? '');
        $birthDate = trim($_POST['birthDate'] ?? '');

        if ($tag === '' || !in_array($kind, [1, 2, 3], true)) {
            http_response_code(400);
            echo 'Bitte Ohrmarkennummer und eine gültige Tierart angeben.';
            return;
        }

        $unit = new \App\Models\Unit(
            tag: $tag,
            kind: $kind,
            description: $description !== '' ? $description : null,
            birthDate: $birthDate !== '' ? $birthDate : null,
            creationDate: date('Y-m-d')
        );

        $id = $this->units->create($unit);

        header('Location: /unit/details?id=' . $id);
        exit;
    }

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Tier-ID.';
            return;
        }

        $unit = $this->units->findById($id);

        if ($unit === null) {
            http_response_code(404);
            echo 'Tier nicht gefunden.';
            return;
        }

        require __DIR__ . '/../Views/Unit/edit.php';
    }

    public function update(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Tier-ID.';
            return;
        }

        $existingUnit = $this->units->findById($id);

        if ($existingUnit === null) {
            http_response_code(404);
            echo 'Tier nicht gefunden.';
            return;
        }

        $tag = trim($_POST['tag'] ?? '');
        $kind = filter_input(INPUT_POST, 'kind', FILTER_VALIDATE_INT);

        if ($tag === '' || !in_array($kind, [1, 2, 3], true)) {
            http_response_code(400);
            echo 'Bitte Ohrmarkennummer und eine gültige Tierart angeben.';
            return;
        }

        $unit = new \App\Models\Unit(
            id: $id,
            tag: $tag,
            kind: $kind,
            description: trim($_POST['description'] ?? '') ?: null,
            birthDate: trim($_POST['birthDate'] ?? '') ?: null,
            creationDate: $existingUnit->creationDate
        );

        $this->units->update($unit);

        header('Location: /unit/details?id=' . $id);
        exit;
    }

    public function delete(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Tier-ID.';
            return;
        }

        $unit = $this->units->findById($id);

        if ($unit === null) {
            http_response_code(404);
            echo 'Tier nicht gefunden.';
            return;
        }

        $this->units->delete($id);

        header('Location: /unit');
        exit;
    }
}