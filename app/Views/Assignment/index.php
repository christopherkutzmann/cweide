<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatDate(?string $date): string
{
    if ($date === null || $date === '') {
        return '–';
    }

    return (new DateTimeImmutable($date))->format('d.m.Y');
}

ob_start();
?>

<h1>Beweidungen</h1>

<p>
    <a href="/assignment/create">Neue Beweidung erstellen</a>
</p>

<table>
    <thead>
        <tr>
            <th>Weide</th>
            <th>Tier</th>
            <th>Beschreibung</th>
            <th>Aufweidung</th>
            <th>Abweidung</th>
            <th>Erstellungsdatum</th>
            <th>Aktionen</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($assignments as $assignment): ?>
            <tr>
                <td>
                    <?= e($assignment['FieldNumber']) ?>
                    <?= e($assignment['FieldDescription']) ?>
                </td>
                <td><?= e($assignment['UnitTag']) ?></td>
                <td><?= e($assignment['Description']) ?></td>
                <td><?= formatDate($assignment['StartDate']) ?></td>
                <td><?= formatDate($assignment['EndDate']) ?></td>
                <td><?= formatDate($assignment['CreationDate']) ?></td>
                <td>
                    <a href="/assignment/edit?id=<?= (int) $assignment['Id'] ?>">Bearbeiten</a> |
                    <a href="/assignment/details?id=<?= (int) $assignment['Id'] ?>">Details</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$content = ob_get_clean();
$pageTitle = 'Beweidungen';

require __DIR__ . '/../Layouts/main.php';