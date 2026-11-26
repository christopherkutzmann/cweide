<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();

?>

<div class="container-fluid px-3 px-xl-0">

    <!-- Seitenüberschrift -->

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h1 class="mb-1">Archivierte Weiden</h1>

            <p class="text-muted mb-0">
                Übersicht aller archivierten Weideflächen
            </p>
        </div>

        <a
            href="/field"
            class="btn btn-outline-primary"
        >
            <span class="me-1">←</span>
            Zum Weidenbestand
        </a>

    </div>


    <?php if (empty($fields)): ?>

        <!-- Keine archivierten Weiden -->

        <div class="alert alert-info mb-0">

            Es sind keine archivierten Weiden vorhanden.

        </div>

    <?php else: ?>

        <!-- Tabelle -->

        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center py-3">

                <strong>Archivierte Weideflächen</strong>

                <span class="fw-medium">
                    <?= count($fields) ?>
                    <?= count($fields) === 1 ? 'Weide' : 'Weiden' ?>
                </span>

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead>

                        <tr>
                            <th>Nummer</th>
                            <th>Beschreibung</th>
                            <th class="text-end">Fläche in m²</th>
                            <th>Erstellt am</th>
                            <th>Archiviert am</th>
                            <th class="text-end">Aktion</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($fields as $field): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <a
                                        href="/field/details?id=<?= (int) $field->id ?>"
                                        class="text-decoration-none"
                                    >
                                        <?= e($field->number) ?>
                                    </a>

                                </td>


                                <td>
                                    <?= e($field->description) ?>
                                </td>


                                <td class="text-end text-nowrap">
                                    <?= number_format($field->area, 0, ',', '.') ?>
                                </td>


                                <td class="text-nowrap">
                                    <?= e(date('d.m.Y', strtotime($field->creationDate))) ?>
                                </td>


                                <td class="text-nowrap">

                                    <span class="text-muted">
                                        <?= e(date('d.m.Y', strtotime($field->archivedDate))) ?>
                                    </span>

                                </td>


                                <td class="text-end">

                                    <a
                                        href="/field/details?id=<?= (int) $field->id ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Details
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php endif; ?>

</div>


<?php

$content = ob_get_clean();

$pageTitle = 'Archivierte Weiden';

require __DIR__ . '/../Layouts/main.php';
