<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<div class="row">
    <div class="col-md-6 col-lg-5 col-xl-4">

        <h1 class="mb-1">Neues Tier erstellen</h1>
        <h4 class="text-muted mb-3">Tierbestand</h4>

        <form action="/unit/store" method="post">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= e($csrfToken) ?>"
            >

            <div class="mb-3">
                <label for="tag" class="form-label">
                    Ohrmarkennummer
                </label>

                <input
                    type="text"
                    id="tag"
                    name="tag"
                    class="form-control"
                    required
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label for="kind" class="form-label">
                    Tierart
                </label>

                <select
                    id="kind"
                    name="kind"
                    class="form-select"
                    required
                >
                    <option value="">Bitte auswählen</option>
                    <option value="1">Rind</option>
                    <option value="2">Pferd</option>
                    <option value="3">Schaf</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">
                    Name/Beschreibung
                </label>

                <input
                    type="text"
                    id="description"
                    name="description"
                    class="form-control"
                >
            </div>

            <div class="mb-3">
                <label for="birthDate" class="form-label">
                    Geburtsdatum
                </label>

                <input
                    type="date"
                    id="birthDate"
                    name="birthDate"
                    class="form-control"
                >
            </div>

            <div class="d-flex gap-2 mt-4">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i class="bi bi-plus-lg"></i>
                    Tier erstellen
                </button>

                <a
                    href="/unit"
                    class="btn btn-outline-secondary"
                >
                    Abbrechen
                </a>
            </div>

        </form>

    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Neues Tier';

require __DIR__ . '/../Layouts/main.php';