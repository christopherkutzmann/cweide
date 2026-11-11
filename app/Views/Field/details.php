<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Weide <?= e($field->number) ?></h1>

<dl>
    <dt>Nummer</dt>
    <dd><?= e($field->number) ?></dd>

    <dt>Beschreibung</dt>
    <dd><?= e($field->description) ?></dd>

    <dt>Fläche</dt>
    <dd><?= number_format($field->area, 2, ',', '.') ?> ha</dd>

    <dt>Erstellt am</dt>
    <dd>
        <?= $field->creationDate !== null
            ? e(date('d.m.Y', strtotime($field->creationDate)))
            : '–' ?>
    </dd>

    <dt>Archiviert am</dt>
    <dd>
        <?= $field->archivedDate !== null
            ? e(date('d.m.Y', strtotime($field->archivedDate)))
            : '–' ?>
    </dd>
</dl>

<p>
    <a href="/field">Zurück zur Weidenübersicht</a>
</p>

<p>
    <a href="/field/edit?id=<?= (int) $field->id ?>">
        Weide bearbeiten
    </a>
</p>

<?php if ($field->archivedDate === null): ?>

    <form method="POST" action="/field/archive">
        <input
            type="hidden"
            name="_csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <input type="hidden" name="id" value="<?= (int) $field->id ?>">

        <button type="submit">
            Weide archivieren
        </button>
    </form>

<?php else: ?>

    <p>
        Archiviert am: <?= e($field->archivedDate) ?>
    </p>

    <form method="POST" action="/field/unarchive">
        <input
            type="hidden"
            name="_csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >
        
        <input type="hidden" name="id" value="<?= (int) $field->id ?>">

        <button type="submit">
            Weide reaktivieren
        </button>
    </form>

<?php endif; ?>

<?php if ($field->archivedDate !== null): ?>

    <hr>

    <form
        method="POST"
        action="/field/delete"
        onsubmit="return confirm('Soll diese Weide wirklich endgültig gelöscht werden? Alle zugehörigen Belegungen werden ebenfalls gelöscht!');"
    >
        <input
            type="hidden"
            name="_csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <input type="hidden" name="id" value="<?= (int) $field->id ?>">

        <button type="submit">
            Weide endgültig löschen
        </button>
    </form>

<?php endif; ?>

<?php
$content = ob_get_clean();
$pageTitle = 'Weide ' . $field->number;

require __DIR__ . '/../Layouts/main.php';