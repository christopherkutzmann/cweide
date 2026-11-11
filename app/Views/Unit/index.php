<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function kindName(int $kind): string
{
    return match ($kind) {
        1 => 'Rind',
        2 => 'Pferd',
        3 => 'Schaf',
        default => 'Unbekannt',
    };
}

ob_start();
?>

<h1>Tierbestand</h1>

<p>
    <a href="/unit/create">Neues Tier erstellen</a>
</p>

<table>
    <thead>
        <tr>
            <th>Ohrmarkennummer</th>
            <th>Viehart</th>
            <th>Name/Beschreibung</th>
            <th>Geburtsdatum</th>
            <th>Erstellungsdatum</th>
            <th>GV</th>
            <th>Aktion</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($units as $unit): ?>
            <tr>
                <td>
                    <a href="/unit/details?id=<?= (int) $unit->id ?>">
                        <?= e($unit->tag) ?>
                    </a>
                </td>
                <td><?= kindName($unit->kind) ?></td>
                <td><?= e($unit->description) ?></td>
                <td><?= e($unit->birthDate) ?></td>
                <td><?= e($unit->creationDate) ?></td>
                <td>
                    <?= number_format($currentGvByUnit[$unit->id], 1, ',', '.') ?>
                </td>
                <td>
                    <a href="/unit/details?id=<?= (int) $unit->id ?>">
                        Details
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$content = ob_get_clean();
$pageTitle = 'Tierbestand';

require __DIR__ . '/../Layouts/main.php';