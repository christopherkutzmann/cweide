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

    return date('d.m.Y', strtotime($date));
}

ob_start();

?>

<div class="container-fluid px-3 px-xl-0">

    <!-- Kopfbereich -->

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <h1 class="mb-1">
                Weide <?= e($field->number) ?>
            </h1>

            <p class="text-muted mb-0">
                Details und Verwaltung der Weidefläche
            </p>

        </div>

        <a
            href="/field"
            class="btn btn-outline-primary"
        >
            <span class="me-1">←</span>
            Weidenübersicht
        </a>

    </div>


    <!-- Weidedaten -->

    <div class="card mb-4">

        <div class="card-header py-3">

            <strong>Weideinformationen</strong>

        </div>


        <div class="card-body p-0">

            <div class="row g-0">

                <div class="col-md-6 p-3 p-md-4 border-bottom border-end-md">

                    <div class="text-muted small mb-1">
                        Nummer
                    </div>

                    <div class="fs-5 fw-semibold">
                        <?= e($field->number) ?>
                    </div>

                </div>


                <div class="col-md-6 p-3 p-md-4 border-bottom">

                    <div class="text-muted small mb-1">
                        Fläche
                    </div>

                    <div class="fs-5 fw-semibold">
                        <?= number_format($field->area, 0, ',', '.') ?> m²
                    </div>

                </div>


                <div class="col-md-6 p-3 p-md-4 border-bottom border-end-md">

                    <div class="text-muted small mb-1">
                        Beschreibung
                    </div>

                    <div class="fw-medium">
                        <?= $field->description !== null && $field->description !== ''
                            ? e($field->description)
                            : '–' ?>
                    </div>

                </div>


                <div class="col-md-6 p-3 p-md-4 border-bottom">

                    <div class="text-muted small mb-1">
                        Erstellt am
                    </div>

                    <div class="fw-medium">
                        <?= e(formatDate($field->creationDate)) ?>
                    </div>

                </div>


                <div class="col-md-6 p-3 p-md-4">

                    <div class="text-muted small mb-1">
                        Archiviert am
                    </div>

                    <div class="fw-medium">

                        <?php if ($field->archivedDate !== null): ?>

                            <span class="badge bg-secondary">
                                <?= e(formatDate($field->archivedDate)) ?>
                            </span>

                        <?php else: ?>

                            <span class="badge bg-success">
                                Nicht archiviert
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- Aktionen -->

    <div class="card">

        <div class="card-header py-3">

            <strong>Aktionen</strong>

        </div>


        <div class="card-body">

            <div class="d-flex flex-wrap gap-2">

                <a
                    href="/field/edit?id=<?= (int) $field->id ?>"
                    class="btn btn-primary"
                >
                    Weide bearbeiten
                </a>


                <?php if ($field->archivedDate === null): ?>

                    <form method="POST" action="/field/archive">

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $field->id ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-outline-secondary"
                            onclick="return confirm('Soll diese Weide archiviert werden?');"
                        >
                            Weide archivieren
                        </button>

                    </form>

                <?php else: ?>

                    <form method="POST" action="/field/unarchive">

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $field->id ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-success"
                        >
                            Weide reaktivieren
                        </button>

                    </form>


                    <form
                        method="POST"
                        action="/field/delete"
                        onsubmit="return confirm('Soll diese Weide wirklich endgültig gelöscht werden? Alle zugehörigen Belegungen werden ebenfalls gelöscht!');"
                    >

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $field->id ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-outline-danger"
                        >
                            Weide endgültig löschen
                        </button>

                    </form>

                <?php endif; ?>

            </div>


            <?php if ($field->archivedDate !== null): ?>

                <div class="alert alert-info mt-4 mb-0">

                    Diese Weide ist archiviert und wird nicht mehr
                    in der regulären Weidenübersicht angezeigt.

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>


<?php

$content = ob_get_clean();

$pageTitle = 'Weide ' . $field->number;

require __DIR__ . '/../Layouts/main.php';
