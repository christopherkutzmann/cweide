<?php

declare(strict_types=1);

use App\Core\Csrf;

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$csrfToken = Csrf::token();

ob_start();
?>

<div class="row">
    <div class="col-md-8 col-lg-6 col-xl-5">

        <h1 class="mb-1">Datenbank</h1>
        <br/>

        <?php if ($successMessage !== null): ?>
            <div class="alert alert-success" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== null): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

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

                        <select name="selection" id="database" class="form-select" required>
                            <option value="current">Aktuelle Datenbank</option>

                            <?php foreach ($backups as $backup): ?>
                                <option value="<?= e($backup) ?>">
                                    Sicherung: <?= e($backup) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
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
                        <h5 class="card-title mb-1">Schema aktualisieren</h5>
                        <p class="text-muted mb-0">
                            Verfügbare Datenbankmigrationen prüfen und ausführen.
                        </p>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted">Ausstehende Migrationen</span>
                    <strong><?= (int) $pendingCount ?></strong>
                </div>

                <?php if (empty($migrations)): ?>

                    <p class="text-muted mb-0">
                        Es sind keine Migrationsdateien vorhanden.
                    </p>

                <?php else: ?>

                    <div class="list-group list-group-flush mb-3">

                        <?php foreach ($migrations as $migration): ?>

                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start gap-2">

                                    <div class="text-break">
                                        <div class="small fw-semibold">
                                            <?= e($migration['filename']) ?>
                                        </div>

                                        <?php if ($migration['applied']): ?>
                                            <div class="text-muted small">
                                                Ausgeführt am
                                                <?= e($migration['applied_at']) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-muted small">
                                                Noch nicht ausgeführt
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($migration['applied']): ?>
                                        <span class="fw-medium">
                                            Ausgeführt
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">
                                            Ausstehend
                                        </span>
                                    <?php endif; ?>

                                </div>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if ($pendingCount > 0): ?>

                    <div class="alert alert-warning small" role="alert">
                        Vor der Ausführung wird automatisch eine Datenbanksicherung
                        erstellt, sofern sich die Datenbank seit der letzten
                        Sicherung verändert hat.
                    </div>

                    <form
                        method="POST"
                        action="/database/migrate"
                        onsubmit="return confirm('Möchtest du alle ausstehenden Datenbankmigrationen ausführen?');"
                    >
                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <button type="submit" class="btn btn-outline-primary">
                            <i class="bi bi-play-fill me-1"></i>
                            Migrationen ausführen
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

        <hr class="my-4">

        <h4 class="text-muted mb-3">API-Zugriff</h4>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-cloud-download fs-3 text-primary me-3"></i>
                    <div>
                        <h5 class="card-title mb-1">Datenbank über API herunterladen</h5>
                        <p class="text-muted mb-0">
                            Ermöglicht den automatisierten Download einer aktuellen Datenbanksicherung.
                        </p>
                    </div>
                </div>

                <?php if (!empty($apiToken)): ?>

                    <div class="mb-3">
                        <label for="api-url" class="form-label">
                            API-Endpunkt
                        </label>

                        <div class="input-group">
                            <input
                                type="text"
                                id="api-url"
                                class="form-control"
                                value="<?= e($apiUrl) ?>"
                                readonly
                            >

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                onclick="copyApiValue('api-url', this)"
                                title="API-Adresse kopieren"
                            >
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="api-token" class="form-label">
                            API-Token
                        </label>

                        <div class="input-group">
                            <input
                                type="password"
                                id="api-token"
                                class="form-control"
                                value="<?= e($apiToken) ?>"
                                readonly
                                autocomplete="off"
                            >

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                onclick="toggleApiToken()"
                                title="Token anzeigen oder verbergen"
                            >
                                <i class="bi bi-eye" id="api-token-eye"></i>
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                onclick="copyApiValue('api-token', this)"
                                title="API-Token kopieren"
                            >
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>

                    <div class="alert alert-warning small mb-3" role="alert">
                        <i class="bi bi-shield-lock-fill me-1"></i>
                        Der API-Token ermöglicht den Zugriff auf die vollständige
                        Datenbank. Behandle ihn wie ein Passwort und gib ihn nicht weiter.
                    </div>

                    <h6 class="mb-2">Verwendung</h6>

                    <p class="small text-muted">
                        Für den Download muss der Token im HTTP-Header
                        <code>Authorization</code> als Bearer-Token übergeben werden.
                    </p>

                    <pre class="bg-body-tertiary border rounded p-3 small mb-0"><code>curl \
  -H "Authorization: Bearer DEIN_API_TOKEN" \
  -o cweide.db \
  "<?= e($apiUrl) ?>"</code></pre>

                <?php else: ?>

                    <div class="alert alert-warning mb-0" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Es ist noch kein API-Token konfiguriert.
                        Bitte richte den Token über die Installationskonfiguration ein.
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
function copyApiValue(inputId, button) {
    const input = document.getElementById(inputId);

    if (!input) {
        return;
    }

    const value = input.value;

    const success = () => {
        const original = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check-lg"></i>';
        button.classList.add('btn-success');

        setTimeout(() => {
            button.innerHTML = original;
            button.classList.remove('btn-success');
        }, 1500);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(value)
            .then(success)
            .catch(() => fallbackCopy(input, success));
    } else {
        fallbackCopy(input, success);
    }
}

function fallbackCopy(input, success) {
    input.focus();
    input.select();
    input.setSelectionRange(0, input.value.length);

    if (document.execCommand('copy')) {
        success();
    }
}

function toggleApiToken() {
    const input = document.getElementById('api-token');
    const icon = document.getElementById('api-token-eye');

    if (!input || !icon) {
        return;
    }

    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php
$content = ob_get_clean();
$pageTitle = 'Datenbank';

require __DIR__ . '/../Layouts/main.php';
