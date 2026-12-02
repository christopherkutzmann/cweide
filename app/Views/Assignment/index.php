<?php

declare(strict_types=1);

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

$baseParameters = [
    'search' => $search,
    'sort' => $sortBy,
    'direction' => $sortDirection,
    'perPage' => $perPage,
];

if ($unitId !== null) {
    $baseParameters['unitId'] = $unitId;
}

/**
 * Erzeugt eine URL für eine bestimmte Seite.
 */
$pageUrl = static function (int $targetPage) use ($baseParameters): string {
    $parameters = $baseParameters;
    $parameters['page'] = $targetPage;

    return '/assignment?' . http_build_query($parameters);
};

/**
 * Erzeugt eine Sortier-URL.
 */
$sortUrl = static function (string $column) use (
    $baseParameters,
    $sortBy,
    $sortDirection
): string {
    $parameters = $baseParameters;

    $parameters['sort'] = $column;
    $parameters['direction'] = (
        $sortBy === $column && $sortDirection === 'asc'
    ) ? 'desc' : 'asc';

    $parameters['page'] = 1;

    return '/assignment?' . http_build_query($parameters);
};

/**
 * Zeigt den aktuellen Sortierpfeil an.
 */
$sortArrow = static function (string $column) use (
    $sortBy,
    $sortDirection
): string {
    if ($sortBy !== $column) {
        return '';
    }

    return $sortDirection === 'asc' ? ' ▲' : ' ▼';
};

$firstEntry = $total > 0
    ? (($page - 1) * $perPage + 1)
    : 0;

$lastEntry = min($page * $perPage, $total);

ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1 class="mb-0">Beweidungen</h1>

    <a href="/assignment/create" class="btn btn-outline-primary">
        <i class="bi bi-plus-lg"></i>
        Neue Beweidung hinzufügen
    </a>
</div>

<?php if ($unitId !== null): ?>
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong>Tierfilter aktiv:</strong>
            Ohrmarkennummer
            <?= e($assignments[0]['UnitTag'] ?? (string) $unitId) ?>
        </div>

        <a href="/assignment" class="alert-link">
            Filter aufheben
        </a>
    </div>
<?php endif; ?>

<div class="row g-3 align-items-end mb-3">

    <div class="col-12 col-md">
        <form method="GET" action="/assignment">
            <?php if ($unitId !== null): ?>
                <input type="hidden" name="unitId" value="<?= (int) $unitId ?>">
            <?php endif; ?>

            <input type="hidden" name="sort" value="<?= e($sortBy) ?>">
            <input type="hidden" name="direction" value="<?= e($sortDirection) ?>">
            <input type="hidden" name="perPage" value="<?= (int) $perPage ?>">

            <label for="assignmentSearch" class="form-label">
                Beweidungen suchen
            </label>

            <div class="input-group">
                <input
                    type="search"
                    class="form-control"
                    id="assignmentSearch"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Weide, Tier oder Beschreibung ..."
                >

                <button class="btn btn-outline-primary" type="submit">
                    <i class="bi bi-search"></i>
                    Suchen
                </button>

                <?php if ($search !== ''): ?>
                    <a
                        href="<?= e('/assignment?' . http_build_query(array_merge($baseParameters, ['search' => '', 'page' => 1]))) ?>"
                        class="btn btn-outline-primary"
                        title="Suche zurücksetzen"
                    >
                        <i class="bi bi-x-lg">Zurücksetzen</i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="col-12 col-md-auto">
        <form method="GET" action="/assignment">
            <?php if ($unitId !== null): ?>
                <input type="hidden" name="unitId" value="<?= (int) $unitId ?>">
            <?php endif; ?>

            <input type="hidden" name="search" value="<?= e($search) ?>">
            <input type="hidden" name="sort" value="<?= e($sortBy) ?>">
            <input type="hidden" name="direction" value="<?= e($sortDirection) ?>">

            <label for="perPage" class="form-label">
                Einträge pro Seite
            </label>

            <select
                class="form-select"
                id="perPage"
                name="perPage"
                onchange="this.form.submit()"
            >
                <option value="25" <?= $perPage === 25 ? 'selected' : '' ?>>
                    25
                </option>
                <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>
                    50
                </option>
                <option value="100" <?= $perPage === 100 ? 'selected' : '' ?>>
                    100
                </option>
            </select>
        </form>
    </div>

</div>

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>
                    <a
                        href="<?= e($sortUrl('field')) ?>"
                        class="text-decoration-none text-dark text-nowrap"
                    >
                        Weide<?= e($sortArrow('field')) ?>
                    </a>
                </th>

                <th>
                    <a
                        href="<?= e($sortUrl('unit')) ?>"
                        class="text-decoration-none text-dark text-nowrap"
                    >
                        Tier<?= e($sortArrow('unit')) ?>
                    </a>
                </th>

                <th>
                    <a
                        href="<?= e($sortUrl('description')) ?>"
                        class="text-decoration-none text-dark"
                    >
                        Beschreibung<?= e($sortArrow('description')) ?>
                    </a>
                </th>

                <th class="text-nowrap">
                    <a
                        href="<?= e($sortUrl('startDate')) ?>"
                        class="text-decoration-none text-dark"
                    >
                        Aufweidung<?= e($sortArrow('startDate')) ?>
                    </a>
                </th>

                <th class="text-nowrap">
                    <a
                        href="<?= e($sortUrl('endDate')) ?>"
                        class="text-decoration-none text-dark"
                    >
                        Abweidung<?= e($sortArrow('endDate')) ?>
                    </a>
                </th>

                <th class="text-nowrap">
                    <a
                        href="<?= e($sortUrl('creationDate')) ?>"
                        class="text-decoration-none text-dark"
                    >
                        Erstellt<?= e($sortArrow('creationDate')) ?>
                    </a>
                </th>

                <th class="text-end text-nowrap">
                    Aktionen
                </th>
            </tr>
        </thead>

        <tbody>
            <?php if ($assignments === []): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Keine Beweidungen gefunden.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td>
                            <strong><?= e($assignment['FieldNumber']) ?></strong>

                            <?php if (!empty($assignment['FieldDescription'])): ?>
                                <br>
                                <small class="text-muted">
                                    <?= e($assignment['FieldDescription']) ?>
                                </small>
                            <?php endif; ?>
                        </td>

                        <td class="text-nowrap">
                            <a
                                href="/unit/details?id=<?= (int) $assignment['UnitID'] ?>"
                                class="text-decoration-none"
                                style="font-weight: 700 !important;"
                            >
                                <?= e($assignment['UnitTag']) ?>
                            </a>
                        </td>

                        <td>
                            <?= e($assignment['Description']) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(formatDate($assignment['StartDate'])) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(formatDate($assignment['EndDate'])) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(formatDate($assignment['CreationDate'])) ?>
                        </td>

                        <td class="text-end text-nowrap">
                            <a
                                href="/assignment/edit?id=<?= (int) $assignment['Id'] ?>"
                                class="btn btn-sm btn-outline-primary"
                                title="Bearbeiten"
                            >
                                <i class="bi bi-pencil"></i>
                                Bearbeiten
                            </a>

                            <a
                                href="/assignment/details?id=<?= (int) $assignment['Id'] ?>"
                                class="btn btn-sm btn-outline-primary"
                                title="Details"
                            >
                                <i class="bi bi-info-circle"></i>
                                Details
                            </a>

                            <form
                                method="POST"
                                action="/assignment/delete"
                                class="d-inline"
                                onsubmit="return confirm('Möchtest du diese Beweidung wirklich löschen?');"
                            >
                                <input
                                    type="hidden"
                                    name="_csrf_token"
                                    value="<?= e(\App\Core\Csrf::token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $assignment['Id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-sm btn-outline-danger"
                                    title="Löschen"
                                >
                                    <i class="bi bi-trash"></i>
                                    Löschen
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">

    <div class="text-muted small">
        <?php if ($total > 0): ?>
            Einträge <?= $firstEntry ?>–<?= $lastEntry ?> von <?= $total ?>
        <?php else: ?>
            Keine Einträge
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Seitennavigation">
            <ul class="pagination pagination-sm mb-0">

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a
                        class="page-link"
                        href="<?= $page > 1 ? e($pageUrl($page - 1)) : '#' ?>"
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
                        <a class="page-link" href="<?= e($pageUrl(1)) ?>">1</a>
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

                <?php if ($visiblePages[count($visiblePages) - 1] < $totalPages): ?>
                    <?php if ($visiblePages[count($visiblePages) - 1] < $totalPages - 1): ?>
                        <li class="page-item disabled">
                            <span class="page-link">…</span>
                        </li>
                    <?php endif; ?>

                    <li class="page-item">
                        <a
                            class="page-link"
                            href="<?= e($pageUrl($totalPages)) ?>"
                        >
                            <?= $totalPages ?>
                        </a>
                    </li>
                <?php endif; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a
                        class="page-link"
                        href="<?= $page < $totalPages ? e($pageUrl($page + 1)) : '#' ?>"
                        aria-label="Nächste Seite"
                    >
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

            </ul>
        </nav>
    <?php endif; ?>

</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Beweidungen';

require __DIR__ . '/../Layouts/main.php';
