<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Archivierte Weiden</h1>

<p>
    <a href="/field">Zurück zum Weidenbestand</a>
</p>

<?php if (empty($fields)): ?>

    <p>Es sind keine archivierten Weiden vorhanden.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>Nummer</th>
                <th>Beschreibung</th>
                <th>Fläche (ha)</th>
                <th>Erstellt am</th>
                <th>Archiviert am</th>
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
                    <td><?= e($field->creationDate) ?></td>
                    <td><?= e($field->archivedDate) ?></td>
                    <td>
                        <a href="/field/details?id=<?= (int) $field->id ?>">
                            Details
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>

<?php
$content = ob_get_clean();
$pageTitle = 'Archivierte Weiden';

require __DIR__ . '/../Layouts/main.php';