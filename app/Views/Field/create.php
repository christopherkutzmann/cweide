<?php
declare(strict_types=1);
?>

<h1>Neue Weide erstellen</h1>

<form method="POST" action="/field/store">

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