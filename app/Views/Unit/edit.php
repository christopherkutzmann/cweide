<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<h1>Tier bearbeiten</h1>

<form action="/unit/update" method="post">

    <input type="hidden" name="id" value="<?= $unit->id ?>">

    <p>
        <label for="tag">Ohrmarkennummer</label><br>
        <input
            type="text"
            id="tag"
            name="tag"
            value="<?= e($unit->tag) ?>"
            required
        >
    </p>

    <p>
        <label for="kind">Tierart</label><br>
        <select id="kind" name="kind" required>
            <option value="1" <?= $unit->kind === 1 ? 'selected' : '' ?>>Rind</option>
            <option value="2" <?= $unit->kind === 2 ? 'selected' : '' ?>>Pferd</option>
            <option value="3" <?= $unit->kind === 3 ? 'selected' : '' ?>>Schaf</option>
        </select>
    </p>

    <p>
        <label for="description">Name/Beschreibung</label><br>
        <input
            type="text"
            id="description"
            name="description"
            value="<?= e($unit->description) ?>"
        >
    </p>

    <p>
        <label for="birthDate">Geburtsdatum</label><br>
        <input
            type="date"
            id="birthDate"
            name="birthDate"
            value="<?= e($unit->birthDate) ?>"
        >
    </p>

    <p>
        <button type="submit">Änderungen speichern</button>
        <a href="/unit/details?id=<?= $unit->id ?>">Abbrechen</a>
    </p>

</form>