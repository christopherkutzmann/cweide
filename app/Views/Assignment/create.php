<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();

$unitsByField = [];

foreach ($units as $unit) {
    $fieldKey = $unit['FieldId'] ?? 0;
    $fieldName = $unit['FieldNumber'] ?? 'Auf keiner Weide';

    if (!isset($unitsByField[$fieldKey])) {
        $unitsByField[$fieldKey] = [
            'name' => $fieldName,
            'units' => [],
        ];
    }

    $unitsByField[$fieldKey]['units'][] = $unit;
}
?>

<div class="row">
    <div class="col-md-6 col-lg-5 col-xl-4">

        <h1 class="mb-1">Neue Beweidung erstellen</h1>
        <h4 class="text-muted mb-3">Beweidung</h4>

        <form action="/assignment/store" method="post">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- Weide -->
            <div class="mb-3">
                <label for="fieldId" class="form-label">Weide</label>

                <select
                    id="fieldId"
                    name="fieldId"
                    class="form-select"
                    required
                >
                    <option value="">Bitte auswählen</option>

                    <?php foreach ($fields as $field): ?>
                        <option value="<?= (int) $field->id ?>">
                            <?= e($field->number) ?>
                            <?php if ($field->description !== null): ?>
                                – <?= e($field->description) ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tiere -->
            <div class="mb-3">

                <label class="form-label">Tiere</label>

                <div class="dropdown">

                    <button
                        type="button"
                        class="btn btn-outline-secondary dropdown-toggle w-100 text-start"
                        id="unitDropdown"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        aria-expanded="false"
                    >
                        <span id="unitDropdownText">
                            Tiere auswählen...
                        </span>
                    </button>

                    <div
                        class="dropdown-menu w-100 p-2"
                        aria-labelledby="unitDropdown"
                    >

                        <div
                            class="unit-tree"
                            id="unitTree"
                        >

                            <?php foreach ($unitsByField as $fieldId => $group): ?>

                                <?php
                                $groupId = 'field-group-' . preg_replace(
                                    '/[^a-zA-Z0-9_-]/',
                                    '-',
                                    (string) $fieldId
                                );
                                ?>

                                <div class="unit-group mb-1">

                                    <!-- Weidengruppe -->
                                    <div class="d-flex align-items-center">

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-link text-decoration-none px-1 py-0 unit-collapse"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= e($groupId) ?>"
                                            aria-expanded="true"
                                            title="Gruppe ein-/ausblenden"
                                        >
                                            <i class="bi bi-chevron-down"></i>
                                        </button>

                                        <div class="form-check flex-grow-1 mb-0">

                                            <input
                                                type="checkbox"
                                                class="form-check-input field-checkbox"
                                                id="field-checkbox-<?= e((string) $fieldId) ?>"
                                                data-field="<?= e((string) $fieldId) ?>"
                                            >

                                            <label
                                                class="form-check-label fw-semibold"
                                                for="field-checkbox-<?= e((string) $fieldId) ?>"
                                            >
                                                <?= e($group['name']) ?>
                                            </label>

                                        </div>

                                    </div>

                                    <!-- Tiere der Gruppe -->
                                    <div
                                        class="collapse show"
                                        id="<?= e($groupId) ?>"
                                    >

                                        <div class="ms-4">

                                            <?php foreach ($group['units'] as $unit): ?>

                                                <div class="form-check">

                                                    <input
                                                        type="checkbox"
                                                        name="unitIds[]"
                                                        value="<?= (int) $unit['Id'] ?>"
                                                        class="form-check-input unit-checkbox"
                                                        id="unit-<?= (int) $unit['Id'] ?>"
                                                        data-field="<?= e((string) $fieldId) ?>"
                                                    >

                                                    <label
                                                        class="form-check-label"
                                                        for="unit-<?= (int) $unit['Id'] ?>"
                                                    >
                                                        <?= e($unit['Tag']) ?>
                                                    </label>

                                                </div>

                                            <?php endforeach; ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="border-top mt-2 pt-2 px-1">
                            <strong>
                                <span id="unitCount">0</span>
                                Tiere ausgewählt
                            </strong>
                        </div>

                    </div>

                </div>

            </div>

            <!-- Aufweidung -->
            <div class="mb-3">
                <label for="startDate" class="form-label">
                    Aufweidung
                </label>

                <input
                    type="date"
                    id="startDate"
                    name="startDate"
                    class="form-control"
                    required
                >
            </div>

            <!-- Abweidung -->
            <div class="mb-3">
                <label for="endDate" class="form-label">
                    Abweidung
                </label>

                <input
                    type="date"
                    id="endDate"
                    name="endDate"
                    class="form-control"
                >
            </div>

            <!-- Beschreibung -->
            <div class="mb-3">
                <label for="description" class="form-label">
                    Beschreibung
                </label>

                <input
                    type="text"
                    id="description"
                    name="description"
                    class="form-control"
                >
            </div>

            <div class="form-text mb-3">
                Eine bestehende Beweidung der ausgewählten Tiere
                wird automatisch am Tag der neuen Aufweidung beendet.
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i class="bi bi-plus-lg"></i>
                    Beweidung erstellen
                </button>

                <a
                    href="/assignment"
                    class="btn btn-outline-secondary"
                >
                    Abbrechen
                </a>
            </div>

        </form>

    </div>
</div>

<style>
    /*
     * Tierauswahl:
     * Die Dropdown-Liste bleibt kompakt und wird bei vielen
     * Tieren scrollbar.
     */
    .unit-tree {
        max-height: 300px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    /*
     * Das Bootstrap-Dropdown soll bei vielen Tieren
     * nicht aus dem Bildschirm laufen.
     */
    .dropdown-menu {
        max-height: 380px;
        overflow: hidden;
    }

    /*
     * Kleine Abstände innerhalb der Tiergruppen.
     */
    .unit-group .form-check {
        margin-bottom: 2px;
    }

    /*
     * Der Pfeil für die aufklappbaren Gruppen.
     */
    .unit-collapse {
        transition: transform 0.15s ease-in-out;
    }

    .unit-collapse[aria-expanded="false"] .bi-chevron-down {
        transform: rotate(-90deg);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const fieldCheckboxes = document.querySelectorAll('.field-checkbox');
    const unitCheckboxes = document.querySelectorAll('.unit-checkbox');
    const unitCount = document.getElementById('unitCount');
    const dropdownText = document.getElementById('unitDropdownText');

    function updateUnitCount() {
        const checkedUnits = document.querySelectorAll(
            '.unit-checkbox:checked'
        );

        const count = checkedUnits.length;

        unitCount.textContent = count;

        if (count === 0) {
            dropdownText.textContent = 'Tiere auswählen...';
        } else if (count === 1) {
            dropdownText.textContent = '1 Tier ausgewählt';
        } else {
            dropdownText.textContent = count + ' Tiere ausgewählt';
        }
    }

    fieldCheckboxes.forEach(function (fieldCheckbox) {

        const fieldId = fieldCheckbox.dataset.field;

        const groupUnits = document.querySelectorAll(
            '.unit-checkbox[data-field="' + fieldId + '"]'
        );

        function updateFieldCheckbox() {

            const checkedCount = Array.from(groupUnits)
                .filter(function (unit) {
                    return unit.checked;
                })
                .length;

            fieldCheckbox.checked =
                groupUnits.length > 0 &&
                checkedCount === groupUnits.length;

            fieldCheckbox.indeterminate =
                checkedCount > 0 &&
                checkedCount < groupUnits.length;

            updateUnitCount();
        }

        fieldCheckbox.addEventListener('change', function () {

            groupUnits.forEach(function (unit) {
                unit.checked = fieldCheckbox.checked;
            });

            updateFieldCheckbox();
        });

        groupUnits.forEach(function (unit) {

            unit.addEventListener('change', function () {
                updateFieldCheckbox();
            });

        });

        updateFieldCheckbox();
    });

    /*
     * Bootstrap Collapse:
     * Pfeil drehen, wenn eine Tiergruppe geöffnet/geschlossen wird.
     */
    document.querySelectorAll('.unit-collapse').forEach(function (button) {

        const targetSelector = button.dataset.bsTarget;
        const target = document.querySelector(targetSelector);

        if (!target) {
            return;
        }

        target.addEventListener('shown.bs.collapse', function () {
            button.setAttribute('aria-expanded', 'true');
        });

        target.addEventListener('hidden.bs.collapse', function () {
            button.setAttribute('aria-expanded', 'false');
        });

    });

    updateUnitCount();
});
</script>

<?php
$content = ob_get_clean();
$pageTitle = 'Neue Beweidung';

require __DIR__ . '/../Layouts/main.php';