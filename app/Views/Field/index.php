<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Weidenbestand</h1>

<p>
    <a href="/field/create">Neue Weide erstellen</a>
    |
    <a href="/field/archived">Archivierte Weiden anzeigen</a>
</p>

<table>
    <thead>
        <tr>
            <th>Nummer</th>
            <th>Beschreibung</th>
            <th>Fläche (ha)</th>
            <th>Erstellt am</th>
            <th>Aktion</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($fields as $field): ?>
            <tr>
                <td>
                    <a href="/field/details?id=<?= (int) $field->id ?>">
                        <?= e($field->number) ?>
                    </a>
                </td>
                <td><?= e($field->description) ?></td>
                <td><?= number_format($field->area, 2, ',', '.') ?></td>
                <td>
                    <?= $field->creationDate !== null
                        ? e(date('d.m.Y', strtotime($field->creationDate)))
                        : '' ?>
                </td>
                <td>
                    <a href="/analysis?fieldId=<?= (int) $field->id ?>">
                        Auswertung
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$content = ob_get_clean();
$pageTitle = 'Weidenbestand';

require __DIR__ . '/../Layouts/main.php';