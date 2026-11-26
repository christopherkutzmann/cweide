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

ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1 class="mb-0">Weidenbestand</h1>

    <div class="d-flex flex-wrap gap-2">
        <a href="/field/archived" class="btn btn-outline-primary">
            <i class="bi bi-archive"></i>
            Archivierte Weiden anzeigen
        </a>

        <a href="/field/create" class="btn btn-outline-primary">
            <i class="bi bi-plus-lg"></i>
            Neue Weide erstellen
        </a>
    </div>
</div>

<div class="row g-3 align-items-end mb-3">
    <div class="col-12 col-md-6 col-lg-4">
        <label for="fieldSearch" class="form-label">
            Weiden suchen
        </label>

        <div class="input-group">
            <input
                type="search"
                id="fieldSearch"
                class="form-control"
                placeholder="Nummer oder Beschreibung ..."
                autocomplete="off"
            >

            <button
                type="button"
                class="btn btn-outline-secondary"
                id="clearFieldSearch"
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
    <table class="table table-striped table-hover align-middle mb-0" id="fieldTable">
        <thead class="table-light">
            <tr>
                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="0"
                        data-type="text"
                    >
                        Nummer <span class="sort-arrow"></span>
                    </button>
                </th>

                <th>
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="1"
                        data-type="text"
                    >
                        Beschreibung <span class="sort-arrow"></span>
                    </button>
                </th>

                <th class="text-end text-nowrap">
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="2"
                        data-type="number"
                    >
                        Fläche in m² <span class="sort-arrow"></span>
                    </button>
                </th>

                <th class="text-nowrap">
                    <button
                        type="button"
                        class="btn btn-link p-0 text-dark text-decoration-none sort-button fw-bold"
                        data-column="3"
                        data-type="date"
                    >
                        Erstellungsdatum <span class="sort-arrow"></span>
                    </button>
                </th>

                <th class="text-end text-nowrap">
                    Aktionen
                </th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($fields as $field): ?>
                <tr>
                    <td class="text-nowrap" data-sort="<?= e($field->number) ?>">
                        <a
                            href="/field/details?id=<?= (int) $field->id ?>"
                            class="text-decoration-none fw-bold"
                        >
                            <?= e($field->number) ?>
                        </a>
                    </td>

                    <td data-sort="<?= e($field->description) ?>">
                        <?= e($field->description) ?>
                    </td>

                    <td
                        class="text-end text-nowrap"
                        data-sort="<?= (float) $field->area ?>"
                    >
                        <?= number_format((float) $field->area, 0, ',', '.') ?>
                    </td>

                    <td
                        class="text-nowrap"
                        data-sort="<?= e($field->creationDate) ?>"
                    >
                        <?= e(formatDate($field->creationDate)) ?>
                    </td>

                    <td class="text-end text-nowrap">
                        <a
                            href="/analysis?fieldId=<?= (int) $field->id ?>"
                            class="btn btn-sm btn-outline-primary"
                            title="Auswertung"
                        >
                            <i class="bi bi-bar-chart"></i>
                            Auswertung
                        </a>

                        <a
                            href="/field/details?id=<?= (int) $field->id ?>"
                            class="btn btn-sm btn-outline-primary"
                            title="Details"
                        >
                            <i class="bi bi-info-circle"></i>
                            Details
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($fields) === 0): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        Keine aktiven Weiden vorhanden.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="text-muted small" id="fieldResultCount">
        <?= count($fields) ?> Weiden
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('fieldTable');
    const tbody = table.querySelector('tbody');
    const searchInput = document.getElementById('fieldSearch');
    const clearButton = document.getElementById('clearFieldSearch');
    const resultCount = document.getElementById('fieldResultCount');

    const dataRows = Array.from(tbody.querySelectorAll('tr'))
        .filter(row => row.cells.length === 5);

    // Suche und Filter
    const filterRows = () => {
        const search = searchInput.value
            .toLocaleLowerCase('de')
            .trim();

        let visibleCount = 0;

        dataRows.forEach(row => {
            const text = Array.from(row.cells)
                .slice(0, 4)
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
            ? `${dataRows.length} Weiden`
            : `${visibleCount} von ${dataRows.length} Weiden`;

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
$pageTitle = 'Weidenbestand';

require __DIR__ . '/../Layouts/main.php';
