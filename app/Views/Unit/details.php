<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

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

<h1>Tierdetails</h1>

<table>
    <tbody>
        <tr>
            <th>Ohrmarkennummer</th>
            <td><?= e($unit->tag) ?></td>
        </tr>
        <tr>
            <th>Viehart</th>
            <td><?= kindName($unit->kind) ?></td>
        </tr>
        <tr>
            <th>Name/Beschreibung</th>
            <td><?= e($unit->description) ?></td>
        </tr>
        <tr>
            <th>Geburtsdatum</th>
            <td><?= e($unit->birthDate) ?></td>
        </tr>
        <tr>
            <th>Erstellungsdatum</th>
            <td><?= e($unit->creationDate) ?></td>
        </tr>
        <tr>
            <th>Großvieheinheiten</th>
            <td><?= number_format($currentGv, 1, ',', '.') ?> GV</td>
        </tr>
    </tbody>
</table>

<p>
    <a href="/unit/edit?id=<?= (int) $unit->id ?>">Tier bearbeiten</a>
</p>

<p>
    <a href="/unit">Zurück zum Tierbestand</a>
</p>

<form
    action="/unit/delete"
    method="post"
    onsubmit="return confirm('Möchtest du dieses Tier wirklich löschen? Alle zugehörigen Beweidungen werden ebenfalls gelöscht.');"
>
    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
    <input type="hidden" name="id" value="<?= (int) $unit->id ?>">
    <button type="submit">Tier löschen</button>
</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Tierdetails';

require __DIR__ . '/../Layouts/main.php';