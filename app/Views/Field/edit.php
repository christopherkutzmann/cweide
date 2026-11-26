<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="mb-1">Weide bearbeiten</h1>
        <p class="text-muted mb-0">
            Angaben zur Weide ändern
        </p>
    </div>

    <a
        href="/field/details?id=<?= (int) $field->id ?>"
        class="btn btn-outline-primary"
    >
        Zurück zu den Weidedetails
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Weideinformationen</h2>
    </div>

    <div class="card-body">

        <form method="POST" action="/field/update">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $field->id ?>"
            >

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="number" class="form-label">
                        Weidenummer
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="number"
                        name="number"
                        value="<?= e($field->number) ?>"
                        required
                    >
                </div>

                <div class="col-md-6">
                    <label for="description" class="form-label">
                        Beschreibung
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="description"
                        name="description"
                        value="<?= e($field->description) ?>"
                    >
                </div>

                <div class="col-md-6">
                    <label for="area" class="form-label">
                        Fläche in m²
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="area"
                        name="area"
                        value="<?= htmlspecialchars((string) $field->area, ENT_QUOTES, 'UTF-8') ?>"
                        step="any"
                        min="0.01"
                        required
                    >
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    Änderungen speichern
                </button>

                <a
                    href="/field/details?id=<?= (int) $field->id ?>"
                    class="btn btn-outline-primary"
                >
                    Abbrechen
                </a>
            </div>

        </form>

    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Weide bearbeiten';

require __DIR__ . '/../Layouts/main.php';
