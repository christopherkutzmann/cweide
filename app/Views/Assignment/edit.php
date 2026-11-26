<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatDate(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }

    return (new DateTimeImmutable($date))->format('Y-m-d');
}

ob_start();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="mb-1">Beweidung bearbeiten</h1>
        <p class="text-muted mb-0">
            Angaben zur Beweidung ändern
        </p>
    </div>

    <a href="/assignment" class="btn btn-outline-primary">
        Zurück zur Beweidungsübersicht
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Beweidungsinformationen</h2>
    </div>

    <div class="card-body">

        <form action="/assignment/update" method="post">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $assignment['Id'] ?>"
            >

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="fieldId" class="form-label">
                        Weide
                    </label>

                    <select
                        id="fieldId"
                        name="fieldId"
                        class="form-select"
                        required
                    >
                        <?php foreach ($fields as $field): ?>
                            <option
                                value="<?= (int) $field->id ?>"
                                <?= (int) $assignment['FieldID'] === (int) $field->id ? 'selected' : '' ?>
                            >
                                <?= e($field->number) ?> <?= e($field->description) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="unitId" class="form-label">
                        Tier
                    </label>

                    <select
                        id="unitId"
                        name="unitId"
                        class="form-select"
                        required
                    >
                        <?php foreach ($units as $unit): ?>
                            <option
                                value="<?= (int) $unit->id ?>"
                                <?= (int) $assignment['UnitID'] === (int) $unit->id ? 'selected' : '' ?>
                            >
                                <?= e($unit->tag) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="startDate" class="form-label">
                        Aufweidung
                    </label>

                    <input
                        type="date"
                        id="startDate"
                        name="startDate"
                        class="form-control"
                        value="<?= e(formatDate($assignment['StartDate'])) ?>"
                        required
                    >
                </div>

                <div class="col-md-6">
                    <label for="endDate" class="form-label">
                        Abweidung
                    </label>

                    <input
                        type="date"
                        id="endDate"
                        name="endDate"
                        class="form-control"
                        value="<?= e(formatDate($assignment['EndDate'])) ?>"
                    >
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">
                        Beschreibung
                    </label>

                    <input
                        type="text"
                        id="description"
                        name="description"
                        class="form-control"
                        value="<?= e($assignment['Description']) ?>"
                    >
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    Änderungen speichern
                </button>

                <a
                    href="/assignment"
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
$pageTitle = 'Beweidung bearbeiten';

require __DIR__ . '/../Layouts/main.php';
