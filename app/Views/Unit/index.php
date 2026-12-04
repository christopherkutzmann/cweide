<?php

declare(strict_types=1);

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

ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1 class="mb-0">Tierbestand</h1>

    <a href="/unit/create" class="btn btn-outline-primary">
        <i class="bi bi-plus-lg"></i>
        Neues Tier hinzufügen
    </a>
</div>

<div class="row g-3 align-items-end mb-3">
    <div class="col-12 col-md-6 col-lg-4">
        <label for="unitSearch" class="form-label">
            Tiere suchen
        </label>

        <div class="input-group">
            <input
                type="search"
                id="unitSearch"
                class="form-control"
                placeholder="Ohrmarkennummer, Viehart, Weide oder Beschreibung ..."
                autocomplete="off"
            >

            <button
                type="button"
                class="btn btn-outline-secondary"
                id="clearUnitSearch"
                title="Suche zurücksetzen"
                aria-label="Suche zurücksetzen"
            >
                <i class="bi bi-x-lg"></i>
                Zurücksetzen
            </button>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle mb-0" id="unitTable">
        <thead class="table-light">
            <tr>
                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="0"
                        data-type="text"
                    >
                        Ohrmarkennummer <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="1"
                        data-type="text"
                    >
                        Viehart <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="2"
                        data-type="text"
                    >
                        Name/Beschreibung <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="3"
                        data-type="text"
                    >
                        Weide <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="4"
                        data-type="date"
                    >
                        Geburtsdatum <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="5"
                        data-type="date"
                    >
                        Erstellungsdatum <span class="sort-arrow"></span>
                    </button>
                </th>

                <th class="text-end">
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="6"
                        data-type="number"
                    >
                        GV <span class="sort-arrow"></span>
                    </button>
                </th>

                <th class="text-end">
                    Aktionen
                </th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($units as $unit): ?>
                <?php
                    $gv = (float) ($currentGvByUnit[$unit->id] ?? 0);

                    $currentField = $currentFieldByUnit[$unit->id] ?? null;

                    $fieldLabel = '';

                    if ($currentField !== null) {
                        $fieldLabel = $currentField['fieldNumber'];
                    }
                ?>

                <tr>
                    <td class="text-nowrap" data-sort="<?= e($unit->tag) ?>">
                        <a
                            href="/unit/details?id=<?= (int) $unit->id ?>"
                            class="text-decoration-none"
                            style="font-weight: 700 !important;"
                        >
                            <?= e($unit->tag) ?>
                        </a>
                    </td>

                    <td data-sort="<?= e(kindName($unit->kind)) ?>">
                        <?= e(kindName($unit->kind)) ?>
                    </td>

                    <td data-sort="<?= e($unit->description) ?>">
                        <?= e($unit->description) ?>
                    </td>

                    <td data-sort="<?= e($currentField['fieldNumber'] ?? '') ?>">
                        <?php if ($currentField !== null): ?>
                            <?= e($fieldLabel) ?>
                        <?php else: ?>
                            <span class="text-muted">–</span>
                        <?php endif; ?>
                    </td>

                    <td class="text-nowrap" data-sort="<?= e($unit->birthDate) ?>">
                        <?= $unit->birthDate ? e(date('d.m.Y', strtotime($unit->birthDate))) : '' ?>
                    </td>

                    <td class="text-nowrap" data-sort="<?= e($unit->creationDate) ?>">
                        <?= e(date('d.m.Y', strtotime($unit->creationDate))) ?>
                    </td>

                    <td
                        class="text-end"
                        data-sort="<?= $gv ?>"
                    >
                        <?= number_format($gv, 1, ',', '.') ?>
                    </td>

                    <td class="unit-actions">
                        <div class="unit-actions-inner">
                            <a
                                href="/assignment?unitId=<?= (int) $unit->id ?>"
                                class="btn btn-sm btn-outline-primary"
                                title="Beweidungen"
                            >
                                <i class="bi bi-tree"></i>
                                Beweidungen
                            </a>

                            <a
                                href="/unit/details?id=<?= (int) $unit->id ?>"
                                class="btn btn-sm btn-outline-primary"
                                title="Details"
                            >
                                <i class="bi bi-info-circle"></i>
                                Details
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($units) === 0): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        Keine Tiere vorhanden.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="text-muted small" id="unitResultCount">
        <?= count($units) ?> Tiere
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('unitTable');

    if (!table) {
        return;
    }

    const tbody = table.querySelector('tbody');
    const searchInput = document.getElementById('unitSearch');
    const clearButton = document.getElementById('clearUnitSearch');
    const resultCount = document.getElementById('unitResultCount');

    const dataRows = Array.from(tbody.querySelectorAll('tr'))
        .filter(row => row.cells.length === 8);

    // Suche und Filter
    const filterRows = () => {
        const search = searchInput.value
            .toLocaleLowerCase('de')
            .trim();

        let visibleCount = 0;

        dataRows.forEach(row => {
            const text = Array.from(row.cells)
                .slice(0, 7)
                .map(cell => cell.textContent)
                .join(' ')
                .toLocaleLowerCase('de');

            const visible = text.includes(search);

            row.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        resultCount.textContent = search === ''
            ? `${dataRows.length} Tiere`
            : `${visibleCount} von ${dataRows.length} Tieren`;

        clearButton.disabled = search === '';
    };

    searchInput.addEventListener('input', filterRows);

    clearButton.addEventListener('click', () => {
        searchInput.value = '';
        filterRows();
        searchInput.focus();
    });

    // Sortierung
    table.querySelectorAll('.sort-button').forEach(button => {
        button.addEventListener('click', () => {
            const column = Number(button.dataset.column);
            const type = button.dataset.type;

            const currentDirection = button.dataset.direction || 'none';
            const direction = currentDirection === 'asc' ? 'desc' : 'asc';

            dataRows.sort((a, b) => {
                const cellA = a.cells[column];
                const cellB = b.cells[column];

                const valueA = cellA.dataset.sort ?? cellA.textContent.trim();
                const valueB = cellB.dataset.sort ?? cellB.textContent.trim();

                // Leere Werte bleiben immer am Ende.
                if (valueA === '' && valueB !== '') return 1;
                if (valueB === '' && valueA !== '') return -1;
                if (valueA === '' && valueB === '') return 0;

                let result = 0;

                if (type === 'number') {
                    result = Number(valueA) - Number(valueB);
                } else if (type === 'date') {
                    result = valueA.localeCompare(valueB);
                } else {
                    result = valueA.localeCompare(valueB, 'de', {
                        numeric: true,
                        sensitivity: 'base'
                    });
                }

                return direction === 'asc' ? result : -result;
            });

            dataRows.forEach(row => tbody.appendChild(row));

            // Andere Sortierpfeile zurücksetzen.
            table.querySelectorAll('.sort-button').forEach(otherButton => {
                otherButton.dataset.direction = 'none';
                otherButton.querySelector('.sort-arrow').textContent = '';
            });

            button.dataset.direction = direction;
            button.querySelector('.sort-arrow').textContent =
                direction === 'asc' ? ' ▲' : ' ▼';

            filterRows();
        });
    });

    // Initiale Anzeige
    filterRows();
});
</script>

<?php
$content = ob_get_clean();
$pageTitle = 'Tierbestand';

require __DIR__ . '/../Layouts/main.php';
