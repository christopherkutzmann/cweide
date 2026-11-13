<?php

declare(strict_types=1);

$csrfToken = \App\Core\Csrf::token();

ob_start();
?>

<div class="row">
    <div class="col-md-6 col-lg-5 col-xl-4">

        <h1 class="mb-1">Neue Weide erstellen</h1>
        <h4 class="text-muted mb-3">Weidenbestand</h4>

        <form method="POST" action="/field/store">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="mb-3">
                <label for="number" class="form-label">
                    Weidenummer
                </label>

                <input
                    type="text"
                    id="number"
                    name="number"
                    class="form-control"
                    required
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">
                    Beschreibung
                </label>

                <input
                    type="text"
                    id="description"
                    name="description"
                    class="form-control"
                >
            </div>

            <div class="mb-3">
                <label for="area" class="form-label">
                    Fläche in m²
                </label>

                <input
                    type="number"
                    id="area"
                    name="area"
                    class="form-control"
                    step="any"
                    min="0.01"
                    required
                >
            </div>

            <div class="d-flex gap-2 mt-4">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i class="bi bi-plus-lg"></i>
                    Weide speichern
                </button>

                <a
                    href="/field"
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
$pageTitle = 'Neue Weide';

require __DIR__ . '/../Layouts/main.php';