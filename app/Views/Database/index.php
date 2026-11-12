<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

ob_start();
?>

<div class="row">
    <div class="col-md-8 col-lg-6 col-xl-5">

        <h1 class="mb-1">Datenbank herunterladen</h1>
        <br/>
        <h4 class="text-muted mb-3">Datensicherung</h4>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-database fs-3 text-primary me-3"></i>
                    <div>
                        <h5 class="card-title mb-1">Datenbank auswählen</h5>
                        <p class="text-muted mb-0">
                            Lade die aktuelle Datenbank oder eine vorhandene Sicherung herunter.
                        </p>
                    </div>
                </div>

                <form method="GET" action="/database/download">

                    <div class="mb-3">
                        <label for="database" class="form-label">
                            Verfügbare Datenbanken
                        </label>

                        <select
                            name="selection"
                            id="database"
                            class="form-select"
                            required
                        >
                            <option value="current">
                                Aktuelle Datenbank
                            </option>

                            <?php foreach ($backups as $backup): ?>
                                <option value="<?= e($backup) ?>">
                                    Sicherung vom <?= e(substr($backup, 7, 10)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>
                        Datenbank herunterladen
                    </button>

                </form>

            </div>
        </div>

        <div class="alert alert-info d-flex align-items-start" role="alert">
            <i class="bi bi-info-circle-fill me-2 mt-1"></i>
            <div>
                <strong>Hinweis zur Datensicherung</strong>
                <p class="mb-0">
                    Die heruntergeladene Datei enthält eine vollständige Kopie
                    der ausgewählten Datenbank. Bewahre sie an einem sicheren
                    Ort auf.
                </p>
            </div>
        </div>

        <?php if (empty($backups)): ?>
            <p class="text-muted small">
                <i class="bi bi-archive me-1"></i>
                Es sind derzeit keine Sicherungen vorhanden.
            </p>
        <?php endif; ?>

    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Datenbank herunterladen';

require __DIR__ . '/../Layouts/main.php';