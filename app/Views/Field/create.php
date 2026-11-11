<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

ob_start();
?>

<h1>Neue Weide erstellen</h1>

<form method="POST" action="/field/store">

    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <div>
        <label for="number">Weidenummer</label>
        <input
            type="text"
            id="number"
            name="number"
            required
        >
    </div>

    <div>
        <label for="description">Beschreibung</label>
        <input
            type="text"
            id="description"
            name="description"
        >
    </div>

    <div>
        <label for="area">Fläche (ha)</label>
        <input
            type="number"
            id="area"
            name="area"
            step="any"
            min="0.01"
            required
        >
    </div>

    <button type="submit">Weide speichern</button>

    <a href="/field">Abbrechen</a>

</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Neue Weide';

require __DIR__ . '/../Layouts/main.php';