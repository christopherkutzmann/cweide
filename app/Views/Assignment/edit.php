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
        return '';
    }

    return (new DateTimeImmutable($date))->format('Y-m-d');
}

ob_start();
?>

<h1>Beweidung bearbeiten</h1>

<form action="/assignment/update" method="post">

    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <input type="hidden" name="id" value="<?= (int) $assignment['Id'] ?>">

    <p>
        <label for="fieldId">Weide</label><br>
        <select id="fieldId" name="fieldId" required>
            <?php foreach ($fields as $field): ?>
                <option
                    value="<?= $field->id ?>"
                    <?= (int) $assignment['FieldID'] === $field->id ? 'selected' : '' ?>
                >
                    <?= e($field->number) ?> <?= e($field->description) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label for="unitId">Tier</label><br>
        <select id="unitId" name="unitId" required>
            <?php foreach ($units as $unit): ?>
                <option
                    value="<?= $unit->id ?>"
                    <?= (int) $assignment['UnitID'] === $unit->id ? 'selected' : '' ?>
                >
                    <?= e($unit->tag) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label for="startDate">Aufweidung</label><br>
        <input
            type="date"
            id="startDate"
            name="startDate"
            value="<?= formatDate($assignment['StartDate']) ?>"
            required
        >
    </p>

    <p>
        <label for="endDate">Abweidung</label><br>
        <input
            type="date"
            id="endDate"
            name="endDate"
            value="<?= formatDate($assignment['EndDate']) ?>"
        >
    </p>

    <p>
        <label for="description">Beschreibung</label><br>
        <input
            type="text"
            id="description"
            name="description"
            value="<?= e($assignment['Description']) ?>"
        >
    </p>

    <p>
        <button type="submit">Änderungen speichern</button>
        <a href="/assignment">Abbrechen</a>
    </p>

</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Beweidung bearbeiten';

require __DIR__ . '/../Layouts/main.php';