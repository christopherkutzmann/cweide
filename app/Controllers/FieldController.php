<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\FieldRepository;

class FieldController
{
    private FieldRepository $fields;

    public function __construct()
    {
        $this->fields = new FieldRepository();
    }

    public function index(): void
    {
        $fields = $this->fields->findActive();

        require __DIR__ . '/../Views/Field/index.php';
    }

    public function archived(): void
    {
        $fields = $this->fields->findArchived();

        require __DIR__ . '/../Views/Field/archived.php';
    }

    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        require __DIR__ . '/../Views/Field/details.php';
    }

    public function create(): void
    {
        require __DIR__ . '/../Views/Field/create.php';
    }

    public function store(): void
    {
        $number = trim($_POST['number'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $area = filter_var($_POST['area'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($number === '' || $area === false || $area === null || $area <= 0) {
            http_response_code(422);
            echo 'Bitte gib eine gültige Nummer und eine Fläche größer als 0 ein.';
            return;
        }

        $field = new \App\Models\Field(
            number: $number,
            description: $description !== '' ? $description : null,
            area: (float) $area,
            creationDate: date('Y-m-d')
        );

        $id = $this->fields->create($field);

        header('Location: /field/details?id=' . $id);
        exit;
    }

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        require __DIR__ . '/../Views/Field/edit.php';
    }

    public function update(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        $number = trim($_POST['number'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $area = filter_var($_POST['area'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($number === '' || $area === false || $area === null || $area <= 0) {
            http_response_code(422);
            echo 'Bitte gib eine gültige Nummer und eine Fläche größer als 0 ein.';
            return;
        }

        $field->number = $number;
        $field->description = $description !== '' ? $description : null;
        $field->area = (float) $area;

        $this->fields->update($field);

        header('Location: /field/details?id=' . $id);
        exit;
    }

    public function archive(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        $this->fields->setArchivedDate($id, date('Y-m-d'));

        header('Location: /field');
        exit;
    }

    public function unarchive(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        $this->fields->setArchivedDate($id, null);

        header('Location: /field');
        exit;
    }

    public function delete(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            http_response_code(400);
            echo 'Ungültige Weiden-ID.';
            return;
        }

        $field = $this->fields->findById($id);

        if ($field === null) {
            http_response_code(404);
            echo 'Weide nicht gefunden.';
            return;
        }

        if ($field->archivedDate === null) {
            http_response_code(422);
            echo 'Aktive Weiden müssen zuerst archiviert werden.';
            return;
        }

        $this->fields->delete($id);

        header('Location: /field');
        exit;
    }
}