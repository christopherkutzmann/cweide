<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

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

<h1>Beweidung – Details</h1>

<dl>
    <dt>Weide</dt>
    <dd><?= e($assignment['FieldNumber']) ?> <?= e($assignment['FieldDescription']) ?></dd>

    <dt>Tier</dt>
    <dd><?= e($assignment['UnitTag']) ?></dd>

    <dt>Tierart</dt>
    <dd><?= e((string) $assignment['UnitKind']) ?></dd>

    <dt>Tierbeschreibung</dt>
    <dd><?= e($assignment['UnitDescription']) ?></dd>

    <dt>Geburtsdatum</dt>
    <dd><?= formatDate($assignment['UnitBirthDate']) ?></dd>

    <dt>Beschreibung der Beweidung</dt>
    <dd><?= e($assignment['Description']) ?></dd>

    <dt>Aufweidung</dt>
    <dd><?= formatDate($assignment['StartDate']) ?></dd>

    <dt>Abweidung</dt>
    <dd><?= formatDate($assignment['EndDate']) ?></dd>

    <dt>Erstellungsdatum</dt>
    <dd><?= formatDate($assignment['CreationDate']) ?></dd>
</dl>

<p>
    <a href="/assignment">Zurück zur Übersicht</a>
</p>

<p>
    <a href="/assignment/edit?id=<?= (int) $assignment['Id'] ?>">
        Beweidung bearbeiten
    </a>
</p>

<hr>

<form
    method="POST"
    action="/assignment/delete"
    onsubmit="return confirm('Soll diese Beweidung wirklich endgültig gelöscht werden?');"
>
    <input
        type="hidden"
        name="_csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <input
        type="hidden"
        name="id"
        value="<?= (int) $assignment['Id'] ?>"
    >

    <button type="submit">
        Beweidung endgültig löschen
    </button>
</form>

<?php
$content = ob_get_clean();
$pageTitle = 'Beweidungsdetails';

require __DIR__ . '/../Layouts/main.php';