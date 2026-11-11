<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

ob_start();
?>

<h1>Neues Tier erstellen</h1>

<form action="/unit/store" method="post">

    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <p>
        <label for="tag">Ohrmarkennummer</label><br>
        <input
            type="text"
            id="tag"
            name="tag"
            required
        >
    </p>

    <p>
        <label for="kind">Tierart</label><br>
        <select id="kind" name="kind" required>
            <option value="">Bitte auswählen</option>
            <option value="1">Rind</option>
            <option value="2">Pferd</option>
            <option value="3">Schaf</option>
        </select>
    </p>

    <p>
        <label for="description">Name/Beschreibung</label><br>
        <input
            type="text"
            id="description"
            name="description"
        >
    </p>

    <p>
        <label for="birthDate">Geburtsdatum</label><br>
        <input
            type="date"
            id="birthDate"
            name="birthDate"
        >
    </p>

    <p>
        <button type="submit">Tier erstellen</button>
        <a href="/unit">Abbrechen</a>
    </p>

</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Neues Tier';

require __DIR__ . '/../Layouts/main.php';