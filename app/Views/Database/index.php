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

        <h1 class="mb-1">Datenbank</h1>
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
                                <?php
                                $backupLabel = preg_replace(
                                    '/^CWeide-|\.db$/',
                                    '',
                                    $backup
                                );
                                ?>

                                <option value="<?= e($backup) ?>">
                                    Sicherung vom <?= e($backupLabel) ?>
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

        <hr class="my-4">

        <h4 class="text-muted mb-3">Datenbankmigrationen</h4>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-arrow-repeat fs-3 text-primary me-3"></i>

                    <div>
                        <h5 class="card-title mb-1">Migrationen verwalten</h5>
                        <p class="text-muted mb-0">
                            Datenbankschema auf den aktuellen Stand bringen.
                        </p>
                    </div>
                </div>

                <?php if ($migrationMessage !== null): ?>
                    <div
                        class="alert alert-<?= e($migrationMessageType) ?>"
                        role="alert"
                    >
                        <?= e($migrationMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Gefundene Migrationen</span>
                    <strong><?= count($migrations) ?></strong>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Noch ausstehend</span>

                    <strong>
                        <?= $pendingMigrationCount ?>
                    </strong>
                </div>

                <?php if (empty($migrations)): ?>

                    <p class="text-muted mb-0">
                        Es wurden keine Migrationsdateien gefunden.
                    </p>

                <?php else: ?>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Migration</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($migrations as $migration): ?>
                                    <tr>
                                        <td>
                                            <div class="small fw-semibold">
                                                <?= e($migration['filename']) ?>
                                            </div>

                                            <?php if ($migration['applied_at'] !== null): ?>
                                                <div class="small text-muted">
                                                    Ausgeführt am
                                                    <?= e(
                                                        (new \DateTimeImmutable(
                                                            $migration['applied_at']
                                                        ))->format('d.m.Y H:i')
                                                    ) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-end">
                                            <?php if ($migration['applied']): ?>
                                                <span class="badge text-bg-success">
                                                    Ausgeführt
                                                </span>
                                            <?php else: ?>
                                                <span class="badge text-bg-warning">
                                                    Ausstehend
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                <?php endif; ?>

                <?php if ($pendingMigrationCount > 0): ?>

                    <div class="alert alert-warning small" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Vor der Ausführung wird automatisch eine Sicherung
                        der aktuellen Datenbank erstellt.
                    </div>

                    <form method="POST" action="/database/migrate">

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= e(\App\Core\Csrf::token()) ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-primary"
                            onclick="return confirm('Möchtest du alle ausstehenden Migrationen jetzt ausführen?');"
                        >
                            <i class="bi bi-play-fill me-1"></i>
                            Ausstehende Migrationen ausführen
                        </button>

                    </form>

                <?php else: ?>

                    <div class="text-success small">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Die Datenbank ist auf dem aktuellen Migrationsstand.
                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Datenbank';

require __DIR__ . '/../Layouts/main.php';