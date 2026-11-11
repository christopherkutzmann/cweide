<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Weide bearbeiten</h1>

<form method="POST" action="/field/update">

    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <input type="hidden" name="id" value="<?= (int) $field->id ?>">

    <div>
        <label for="number">Weidenummer</label>
        <input
            type="text"
            id="number"
            name="number"
            value="<?= e($field->number) ?>"
            required
        >
    </div>

    <div>
        <label for="description">Beschreibung</label>
        <input
            type="text"
            id="description"
            name="description"
            value="<?= e($field->description) ?>"
        >
    </div>

    <div>
        <label for="area">Fläche (ha)</label>
        <input
            type="number"
            id="area"
            name="area"
            value="<?= htmlspecialchars((string) $field->area, ENT_QUOTES, 'UTF-8') ?>"
            step="any"
            min="0.01"
            required
        >
    </div>

    <button type="submit">Änderungen speichern</button>

    <a href="/field/details?id=<?= (int) $field->id ?>">Abbrechen</a>

</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Weide bearbeiten';

require __DIR__ . '/../Layouts/main.php';