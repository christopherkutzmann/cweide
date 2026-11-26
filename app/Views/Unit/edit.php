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
        <h1 class="mb-1">Tier bearbeiten</h1>
        <p class="text-muted mb-0">
            Angaben zum Tier ändern
        </p>
    </div>

    <a
        href="/unit/details?id=<?= (int) $unit->id ?>"
        class="btn btn-outline-primary"
    >
        Zurück zu den Tierdetails
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Tierinformationen</h2>
    </div>

    <div class="card-body">

        <form action="/unit/update" method="post">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $unit->id ?>"
            >

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="tag" class="form-label">
                        Ohrmarkennummer
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="tag"
                        name="tag"
                        value="<?= e($unit->tag) ?>"
                        required
                    >
                </div>

                <div class="col-md-6">
                    <label for="kind" class="form-label">
                        Tierart
                    </label>

                    <select
                        class="form-select"
                        id="kind"
                        name="kind"
                        required
                    >
                        <option value="1" <?= (int) $unit->kind === 1 ? 'selected' : '' ?>>
                            Rind
                        </option>

                        <option value="2" <?= (int) $unit->kind === 2 ? 'selected' : '' ?>>
                            Pferd
                        </option>

                        <option value="3" <?= (int) $unit->kind === 3 ? 'selected' : '' ?>>
                            Schaf
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="description" class="form-label">
                        Name / Beschreibung
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="description"
                        name="description"
                        value="<?= e($unit->description) ?>"
                    >
                </div>

                <div class="col-md-6">
                    <label for="birthDate" class="form-label">
                        Geburtsdatum
                    </label>

                    <input
                        type="date"
                        class="form-control"
                        id="birthDate"
                        name="birthDate"
                        value="<?= e($unit->birthDate) ?>"
                    >
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    Änderungen speichern
                </button>

                <a
                    href="/unit/details?id=<?= (int) $unit->id ?>"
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
$pageTitle = 'Tier bearbeiten';

require __DIR__ . '/../Layouts/main.php';
