<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Neue Beweidung erstellen</h1>

<form action="/assignment/store" method="post">

    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <p>
        <label for="fieldId">Weide</label><br>
        <select id="fieldId" name="fieldId" required>
            <option value="">Bitte auswählen</option>

            <?php foreach ($fields as $field): ?>
                <option value="<?= $field->id ?>">
                    <?= e($field->number) ?>
                    <?= e($field->description) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <strong>Tiere</strong>
    </p>

    <?php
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

    <div id="unitTree">

        <?php foreach ($unitsByField as $fieldId => $group): ?>

            <div class="unit-group">

                <label>
                    <input
                        type="checkbox"
                        class="field-checkbox"
                        data-field="<?= e((string) $fieldId) ?>"
                    >
                    <strong><?= e($group['name']) ?></strong>
                </label>

                <div class="unit-children" style="margin-left: 25px;">

                    <?php foreach ($group['units'] as $unit): ?>

                        <label style="display: block;">
                            <input
                                type="checkbox"
                                name="unitIds[]"
                                value="<?= (int) $unit['Id'] ?>"
                                class="unit-checkbox"
                                data-field="<?= e((string) $fieldId) ?>"
                            >
                            <?= e($unit['Tag']) ?>
                        </label>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <p><strong><span id="unitCount">0</span> Tiere ausgewählt</strong></p>

    <p>
        <label for="startDate">Aufweidung</label><br>
        <input type="date" id="startDate" name="startDate" required>
    </p>

    <p>
        <label for="endDate">Abweidung</label><br>
        <input type="date" id="endDate" name="endDate">
    </p>

    <p>
        <label for="description">Beschreibung</label><br>
        <input type="text" id="description" name="description">
    </p>

    <p>
        <small>
            Eine bestehende Beweidung der ausgewählten Tiere
            wird automatisch am Tag der neuen Aufweidung beendet.
        </small>
    </p>

    <p>
        <button type="submit">Beweidung erstellen</button>
        <a href="/assignment">Abbrechen</a>
    </p>

</form>

<script>
const fieldCheckboxes = document.querySelectorAll('.field-checkbox');

function updateUnitCount() {
    const count = document.querySelectorAll(
        '.unit-checkbox:checked'
    ).length;

    document.getElementById('unitCount').textContent = count;
}

fieldCheckboxes.forEach(fieldCheckbox => {
    const fieldId = fieldCheckbox.dataset.field;

    const unitCheckboxes = document.querySelectorAll(
        '.unit-checkbox[data-field="' + fieldId + '"]'
    );

    function updateFieldCheckbox() {
        const checkedCount = [...unitCheckboxes]
            .filter(unit => unit.checked).length;

        fieldCheckbox.checked =
            checkedCount === unitCheckboxes.length;

        fieldCheckbox.indeterminate =
            checkedCount > 0 &&
            checkedCount < unitCheckboxes.length;

        updateUnitCount();
    }

    fieldCheckbox.addEventListener('change', function () {
        unitCheckboxes.forEach(unit => {
            unit.checked = this.checked;
        });

        updateFieldCheckbox();
    });

    unitCheckboxes.forEach(unit => {
        unit.addEventListener('change', updateFieldCheckbox);
    });

    updateFieldCheckbox();
});

updateUnitCount();
</script>

<?php
$content = ob_get_clean();
$pageTitle = 'Neue Beweidung';

require __DIR__ . '/../Layouts/main.php';