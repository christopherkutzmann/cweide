<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function kindName(int $kind): string
{
    return match ($kind) {
        1 => 'Rind',
        2 => 'Pferd',
        3 => 'Schaf',
        default => 'Unbekannt',
    };
}

function formatDate(?string $date): string
{
    if ($date === null || $date === '') {
        return '–';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('d.m.Y', $timestamp)
        : e($date);
}

ob_start();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="mb-1">Tierdetails</h1>
        <p class="text-muted mb-0">
            Informationen zum Tier
        </p>
    </div>

    <a href="/unit" class="btn btn-outline-primary">
        Zurück zum Tierbestand
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Tierinformationen</h2>
    </div>

    <div class="card-body">
        <div class="row g-4">

            <div class="col-md-6">
                <div class="text-muted small mb-1">Ohrmarkennummer</div>
                <div class="fw-semibold">
                    <?= e($unit->tag) ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small mb-1">Viehart</div>
                <div class="fw-semibold">
                    <?= e(kindName((int) $unit->kind)) ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small mb-1">Name / Beschreibung</div>
                <div class="fw-semibold">
                    <?= e($unit->description) ?: '–' ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small mb-1">Geburtsdatum</div>
                <div class="fw-semibold">
                    <?= formatDate($unit->birthDate) ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small mb-1">Erstellungsdatum</div>
                <div class="fw-semibold">
                    <?= formatDate($unit->creationDate) ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small mb-1">Großvieheinheiten</div>
                <div class="fw-semibold">
                    <?= number_format($currentGv, 1, ',', '.') ?> GV
                </div>
            </div>

        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Aktionen</h2>
    </div>

    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">

            <a
                href="/unit/edit?id=<?= (int) $unit->id ?>"
                class="btn btn-outline-primary"
            >
                Tier bearbeiten
            </a>

            <form
                action="/unit/delete"
                method="post"
                onsubmit="return confirm('Möchtest du dieses Tier wirklich löschen? Alle zugehörigen Beweidungen werden ebenfalls gelöscht.');"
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
                    value="<?= (int) $unit->id ?>"
                >

                <button type="submit" class="btn btn-outline-danger">
                    Tier löschen
                </button>
            </form>

            <a href="/unit" class="btn btn-outline-primary">
                Zurück zum Tierbestand
            </a>

        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Tierdetails';

require __DIR__ . '/../Layouts/main.php';
