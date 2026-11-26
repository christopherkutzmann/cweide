<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}

$baseParameters = [
    'perPage' => $perPage,
];

if ($fieldId !== null) {
    $baseParameters['fieldId'] = $fieldId;
}

if ($startDate !== '') {
    $baseParameters['startDate'] = $startDate;
}

if ($endDate !== '') {
    $baseParameters['endDate'] = $endDate;
}

$pageUrl = static function (int $targetPage) use (
    $baseParameters
): string {
    $parameters = $baseParameters;
    $parameters['page'] = $targetPage;

    return '/analysis?' . http_build_query($parameters);
};

$firstEntry = $total > 0
    ? (($page - 1) * $perPage + 1)
    : 0;

$lastEntry = min(
    $page * $perPage,
    $total
);

ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

    <h1 class="mb-0">
        Auswertung
    </h1>

    <div class="d-flex flex-wrap gap-2">

        <a
            href="/analysis"
            class="btn btn-outline-primary"
        >
            <i class="bi bi-arrow-counterclockwise"></i>
            Filter zurücksetzen
        </a>

        <button
            type="submit"
            form="analysisFilter"
            class="btn btn-outline-primary"
        >
            <i class="bi bi-bar-chart"></i>
            Auswerten
        </button>

    </div>

</div>

<form
    method="GET"
    action="/analysis"
    id="analysisFilter"
>

    <div class="row g-3 align-items-end mb-4">

        <div class="col-12 col-md-6 col-xl-4">

            <label for="fieldId" class="form-label">
                Weide
            </label>

            <select
                name="fieldId"
                id="fieldId"
                class="form-select"
                onchange="this.form.submit()"
            >
                <option value="">
                    alle Weiden
                </option>

                <?php foreach ($fields as $field): ?>

                    <option
                        value="<?= (int) $field->id ?>"
                        <?= $fieldId === $field->id
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($field->number) ?>

                        <?php if ($field->description !== null): ?>
                            – <?= e($field->description) ?>
                        <?php endif; ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-12 col-md-6 col-xl-3">

            <label for="startDate" class="form-label">
                Startdatum
            </label>

            <input
                type="date"
                id="startDate"
                name="startDate"
                class="form-control"
                value="<?= e($startDate) ?>"
                onchange="this.form.submit()"
            >

        </div>

        <div class="col-12 col-md-6 col-xl-3">

            <label for="endDate" class="form-label">
                Enddatum
            </label>

            <input
                type="date"
                id="endDate"
                name="endDate"
                class="form-control"
                value="<?= e($endDate) ?>"
                onchange="this.form.submit()"
            >

        </div>

    </div>

</form>

<?php if ($total === 0): ?>

    <div class="alert alert-info">
        Für den gewählten Zeitraum liegen keine
        Beweidungsdaten vor.
    </div>

<?php else: ?>

    <div class="table-responsive">

        <table class="table table-striped table-hover align-middle mb-0">

            <thead class="table-light">

                <tr>
                    <th class="text-end">Lfd. Nr.</th>
                    <th class="text-nowrap">Datum von</th>
                    <th class="text-nowrap">Datum bis</th>
                    <th class="text-end">Tage</th>
                    <th class="text-end text-nowrap">Anzahl der Tiere</th>
                    <th>Tiere</th>
                    <th class="text-end">GV</th>
                    <th class="text-end text-nowrap">GV x Tage</th>
                </tr>

            </thead>

            <tbody>

                <?php
                $number = $firstEntry;
                ?>

                <?php foreach ($periods as $period): ?>

                    <?php $detailsId = 'animalDetails' . $number; ?>

                    <tr class="fw-semibold">

                        <td class="text-end align-top">
                            <?= $number ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(
                                date(
                                    'd.m.Y',
                                    strtotime($period->startDate)
                                )
                            ) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(
                                date(
                                    'd.m.Y',
                                    strtotime($period->endDate)
                                )
                            ) ?>
                        </td>

                        <td class="text-end">
                            <?= (int) $period->duration ?>
                        </td>

                        <td class="text-end">
                            <?= (int) $period->unitCount ?>
                        </td>

                        <td class="text-nowrap">

                            <?= e($period->detailUnitCount) ?>

                            <?php if (!empty($period->unitTags)): ?>

                                <button
                                    type="button"
                                    class="btn btn-link btn-sm p-0 ms-2 text-decoration-none text-secondary"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#<?= e($detailsId) ?>"
                                    aria-expanded="false"
                                    aria-controls="<?= e($detailsId) ?>"
                                    title="Tierliste anzeigen"
                                    style="font-size: 16px;"
                                >
                                    ⓘ
                                </button>

                            <?php endif; ?>

                        </td>

                        <td class="text-end text-nowrap">
                            <?= number_format(
                                $period->sumGv,
                                1,
                                ',',
                                '.'
                            ) ?>
                        </td>

                        <td class="text-end text-nowrap">
                            <?= number_format(
                                $period->gvDays,
                                1,
                                ',',
                                '.'
                            ) ?>
                        </td>

                    </tr>

                    <?php if (!empty($period->unitTags)): ?>

                        <tr class="table-light">

                            <td colspan="5" class="py-0"></td>

                            <td class="py-0">

                                <div
                                    class="collapse"
                                    id="<?= e($detailsId) ?>"
                                >

                                    <ul class="my-2 small text-muted list-unstyled">

                                        <?php foreach ($period->unitTags as $unitTag): ?>

                                            <li>
                                                <?= e($unitTag) ?>
                                            </li>

                                        <?php endforeach; ?>

                                    </ul>

                                </div>

                            </td>

                            <td colspan="2" class="py-0"></td>

                        </tr>

                    <?php endif; ?>

                    <?php $number++; ?>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">

        <div class="text-muted small">
            Einträge
            <?= $firstEntry ?>–<?= $lastEntry ?>
            von <?= $total ?>
        </div>

        <div>

            <label for="perPage" class="visually-hidden">
                Einträge pro Seite
            </label>

            <form
                method="GET"
                action="/analysis"
                class="d-inline"
            >

                <?php if ($fieldId !== null): ?>
                    <input
                        type="hidden"
                        name="fieldId"
                        value="<?= (int) $fieldId ?>"
                    >
                <?php endif; ?>

                <?php if ($startDate !== ''): ?>
                    <input
                        type="hidden"
                        name="startDate"
                        value="<?= e($startDate) ?>"
                    >
                <?php endif; ?>

                <?php if ($endDate !== ''): ?>
                    <input
                        type="hidden"
                        name="endDate"
                        value="<?= e($endDate) ?>"
                    >
                <?php endif; ?>

                <input
                    type="hidden"
                    name="page"
                    value="1"
                >

                <select
                    name="perPage"
                    id="perPage"
                    class="form-select form-select-sm"
                    onchange="this.form.submit()"
                >
                    <option
                        value="25"
                        <?= $perPage === 25 ? 'selected' : '' ?>
                    >
                        25 pro Seite
                    </option>

                    <option
                        value="50"
                        <?= $perPage === 50 ? 'selected' : '' ?>
                    >
                        50 pro Seite
                    </option>

                    <option
                        value="100"
                        <?= $perPage === 100 ? 'selected' : '' ?>
                    >
                        100 pro Seite
                    </option>

                </select>

            </form>

        </div>

    </div>

    <?php if ($totalPages > 1): ?>

        <nav class="mt-3" aria-label="Seitennavigation">

            <ul class="pagination pagination-sm justify-content-center">

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= $page > 1
                            ? e($pageUrl($page - 1))
                            : '#' ?>"
                        aria-label="Vorherige Seite"
                    >
                        <i class="bi bi-chevron-left"></i>
                    </a>

                </li>

                <?php
                $visiblePages = [];

                for (
                    $i = max(1, $page - 2);
                    $i <= min($totalPages, $page + 2);
                    $i++
                ) {
                    $visiblePages[] = $i;
                }
                ?>

                <?php if ($visiblePages[0] > 1): ?>

                    <li class="page-item">
                        <a class="page-link" href="<?= e($pageUrl(1)) ?>">
                            1
                        </a>
                    </li>

                    <?php if ($visiblePages[0] > 2): ?>
                        <li class="page-item disabled">
                            <span class="page-link">…</span>
                        </li>
                    <?php endif; ?>

                <?php endif; ?>

                <?php foreach ($visiblePages as $visiblePage): ?>

                    <li class="page-item <?= $visiblePage === $page ? 'active' : '' ?>">

                        <a
                            class="page-link"
                            href="<?= e($pageUrl($visiblePage)) ?>"
                        >
                            <?= $visiblePage ?>
                        </a>

                    </li>

                <?php endforeach; ?>

                <?php
                $lastVisiblePage = $visiblePages[count($visiblePages) - 1];
                ?>

                <?php if ($lastVisiblePage < $totalPages): ?>

                    <?php if ($lastVisiblePage < $totalPages - 1): ?>
                        <li class="page-item disabled">
                            <span class="page-link">…</span>
                        </li>
                    <?php endif; ?>

                    <li class="page-item">
                        <a class="page-link" href="<?= e($pageUrl($totalPages)) ?>">
                            <?= $totalPages ?>
                        </a>
                    </li>

                <?php endif; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= $page < $totalPages
                            ? e($pageUrl($page + 1))
                            : '#' ?>"
                        aria-label="Nächste Seite"
                    >
                        <i class="bi bi-chevron-right"></i>
                    </a>

                </li>

            </ul>

        </nav>

    <?php endif; ?>

<?php endif; ?>

<?php
$content = ob_get_clean();
$pageTitle = 'Auswertung';

require __DIR__ . '/../Layouts/main.php';
?>