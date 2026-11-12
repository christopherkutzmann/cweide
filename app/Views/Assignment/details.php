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
        return '–';
    }

    return (new DateTimeImmutable($date))->format('d.m.Y');
}

ob_start();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="mb-1">Beweidung – Details</h1>
        <p class="text-muted mb-0">
            Informationen zur ausgewählten Beweidung
        </p>
    </div>

    <a href="/assignment" class="btn btn-outline-primary">
        Zurück zur Übersicht
    </a>
</div>

<div class="row g-4 mb-4">

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 mb-0">Weide und Tier</h2>
            </div>

            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted small mb-1">Weide</div>
                    <div class="fw-semibold">
                        <?= e($assignment['FieldNumber']) ?>
                        <?= e($assignment['FieldDescription']) ?>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Ohrmarkennummer</div>
                    <div class="fw-semibold">
                        <?= e($assignment['UnitTag']) ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Tierart</div>
                    <div class="fw-semibold">
                        <?php
                        $kindName = match ((int) $assignment['UnitKind']) {
                            1 => 'Rind',
                            2 => 'Pferd',
                            3 => 'Schaf',
                            default => 'Unbekannt',
                        };
                        ?>
                        <?= e($kindName) ?>
                    </div>
                </div>

                <div>
                    <div class="text-muted small mb-1">Tierbeschreibung</div>
                    <div class="fw-semibold">
                        <?= e($assignment['UnitDescription']) ?: '–' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 mb-0">Beweidungszeitraum</h2>
            </div>

            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted small mb-1">Geburtsdatum</div>
                    <div class="fw-semibold">
                        <?= formatDate($assignment['UnitBirthDate']) ?>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Aufweidung</div>
                    <div class="fw-semibold">
                        <?= formatDate($assignment['StartDate']) ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Abweidung</div>
                    <div class="fw-semibold">
                        <?= formatDate($assignment['EndDate']) ?>
                    </div>
                </div>

                <div>
                    <div class="text-muted small mb-1">Erstellungsdatum</div>
                    <div class="fw-semibold">
                        <?= formatDate($assignment['CreationDate']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Beschreibung</h2>
    </div>

    <div class="card-body">
        <?= $assignment['Description'] !== null && $assignment['Description'] !== ''
            ? nl2br(e($assignment['Description']))
            : '<span class="text-muted">Keine Beschreibung vorhanden.</span>' ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Aktionen</h2>
    </div>

    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">

            <a
                href="/assignment/edit?id=<?= (int) $assignment['Id'] ?>"
                class="btn btn-primary"
            >
                Beweidung bearbeiten
            </a>

            <a
                href="/assignment"
                class="btn btn-outline-secondary"
            >
                Zurück zur Übersicht
            </a>

            <form
                method="POST"
                action="/assignment/delete"
                onsubmit="return confirm('Soll diese Beweidung wirklich endgültig gelöscht werden?');"
                class="m-0"
            >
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

                <button type="submit" class="btn btn-outline-danger">
                    Beweidung endgültig löschen
                </button>
            </form>

        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Beweidungsdetails';

require __DIR__ . '/../Layouts/main.php';
