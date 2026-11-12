<?php

declare(strict_types=1);

ob_start();
?>

<h1>Datenbank herunterladen</h1>

<form method="GET" action="/database/download">

    <div>
        <label for="database">Datenbank</label>

        <select name="selection" id="database" required>
            <option value="current">
                Aktuelle Datenbank
            </option>

            <?php foreach ($backups as $backup): ?>
                <option value="<?= htmlspecialchars(
                    $backup,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>">
                    Sicherung <?= htmlspecialchars(
                        substr($backup, 7, 10),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <p>
        <button type="submit">
            Datenbank herunterladen
        </button>
    </p>

</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Datenbank herunterladen';

require __DIR__ . '/../Layouts/main.php';
