#!/usr/bin/env bash

set -Eeuo pipefail

# ==================================================
# cweide - Installations- und Verwaltungswerkzeug
# ==================================================

APP_NAME="cweide"
APP_USER=""
APP_GROUP=""

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"

ENV_DIRECTORY="/etc/cweide"
ENV_FILE="${ENV_DIRECTORY}/cweide.env"

SYSTEMD_SERVICE="/etc/systemd/system/cweide.service"
SERVICE_NAME="cweide.service"

NIX_DIRECTORY="/var/lib/cweide-runtime"
FPM_LINK="${NIX_DIRECTORY}/php-fpm"

DATA_DIRECTORY="/var/lib/cweide"
DATABASE_FILE="${DATA_DIRECTORY}/cweide.db"
EMPTY_DATABASE="${PROJECT_ROOT}/database/cweide_empty.db"
BACKUP_DIRECTORY="${DATA_DIRECTORY}/backups"
LEGACY_DATABASE_FILE="${PROJECT_ROOT}/database/cweide.db"
LEGACY_BACKUP_DIRECTORY="${PROJECT_ROOT}/storage/backups"

STORAGE_DIRECTORY="${PROJECT_ROOT}/storage"

PHP_BIN=""
COMPOSER_BIN=""
FPM_OUTPUT=""

CHECK_FAILURES=0
CHECK_WARNINGS=0

# ==================================================
# Benutzer und Gruppe des Webservers erkennen
# ==================================================

detect_app_account() {
    local os_id
    local preferred_user
    local fallback_user

    os_id="$(. /etc/os-release 2>/dev/null; printf '%s' "${ID:-}")"

    case "${os_id}" in
        debian)
            preferred_user="www-data"
            fallback_user="nginx"
            ;;
        centos|rhel|rocky|almalinux|ol)
            preferred_user="nginx"
            fallback_user="www-data"
            ;;
        *)
            preferred_user="nginx"
            fallback_user="www-data"
            ;;
    esac

    if id "${preferred_user}" >/dev/null 2>&1; then
        APP_USER="${preferred_user}"
    elif id "${fallback_user}" >/dev/null 2>&1; then
        APP_USER="${fallback_user}"
    else
        APP_USER="${preferred_user}"
    fi

    if id "${APP_USER}" >/dev/null 2>&1; then
        APP_GROUP="$(id -gn "${APP_USER}")"
        return 0
    fi

    APP_GROUP="${APP_USER}"
    return 1
}

# ==================================================
# Ausgabe und Hilfsfunktionen
# ==================================================

info() {
    echo
    echo "[INFO] $*"
}

success() {
    echo "[OK] $*"
}

warning() {
    echo "[WARNUNG] $*" >&2
    CHECK_WARNINGS=$((CHECK_WARNINGS + 1))
}

error() {
    echo
    echo "[FEHLER] $*" >&2
    exit 1
}

require_root() {
    if [[ "$(id -u)" -ne 0 ]]; then
        error "Dieser Befehl muss mit root-Rechten ausgeführt werden."
    fi
}

require_command() {
    if ! command -v "$1" >/dev/null 2>&1; then
        error "Benötigtes Programm nicht gefunden: $1"
    fi
}

# ==================================================
# Hilfe
# ==================================================

show_help() {
    cat <<'EOF'

cweide - Installations- und Verwaltungswerkzeug

VERWENDUNG:
  sudo ./deployment/install.sh <BEFEHL>
  ./deployment/install.sh <BEFEHL>

INSTALLATION:
  install       cweide installieren
  check         Systemvoraussetzungen überprüfen

VERWALTUNG:
  status        Status der Dienste anzeigen
  restart       PHP-FPM neu starten
  stop          PHP-FPM stoppen
  logs          PHP-FPM-Logs anzeigen
  update        cweide aktualisieren
  version       Installierte Version anzeigen
  api-token     API-Token erzeugen oder prüfen

DATENBANK:
  database      Datenbankinformationen anzeigen
  backup        Datenbank-Backup erstellen

ZUGANG:
  password      Zugangsdaten ändern

HILFE:
  -h, --help    Diese Hilfe anzeigen
  help          Diese Hilfe anzeigen

BEISPIELE:
  ./deployment/install.sh --help
  ./deployment/install.sh check
  sudo ./deployment/install.sh install
  sudo ./deployment/install.sh status
  sudo ./deployment/install.sh logs
  sudo ./deployment/install.sh backup
  sudo ./deployment/install.sh password
  sudo ./deployment/install.sh update

HINWEISE:
  - Installation und Systemänderungen benötigen root-Rechte.
  - nginx wird vom Betriebssystem verwaltet und nicht automatisch
    durch dieses Skript installiert oder konfiguriert.
  - Debian verwendet www-data, CentOS/RHEL verwendet nginx,
    sofern der jeweilige Webserver-Benutzer vorhanden ist.
  - Die Datenbankmigrationen werden über die cweide-
    Anwendung ausgeführt.
  - Zugangsdaten werden ausschließlich als Passwort-Hash
    in /etc/cweide/cweide.env gespeichert.
  - Der API-Token wird ebenfalls dort gespeichert.
  - Produktive Datenbank: /var/lib/cweide/cweide.db
  - Produktive Backups:   /var/lib/cweide/backups
  - PHP-FPM-Nix-Link:     /var/lib/cweide-runtime/php-fpm

EOF
}

# ==================================================
# Systemvoraussetzungen prüfen
# ==================================================

check_ok() {
    printf '  [OK]       %s\n' "$1"
}

check_fail() {
    printf '  [FEHLER]   %s\n' "$1" >&2
    CHECK_FAILURES=$((CHECK_FAILURES + 1))
}

check_warning() {
    printf '  [WARNUNG]  %s\n' "$1"
    CHECK_WARNINGS=$((CHECK_WARNINGS + 1))
}

check_system() {

    CHECK_FAILURES=0
    CHECK_WARNINGS=0

    echo
    echo "========================================"
    echo " cweide - Systemprüfung"
    echo "========================================"
    echo

    if [[ -f /etc/os-release ]]; then
        . /etc/os-release

        case "${ID:-}" in
            debian)
                check_ok "Debian erkannt (${VERSION_ID:-unbekannt})"
                ;;
            centos)
                check_ok "CentOS erkannt (${PRETTY_NAME:-CentOS})"
                ;;
            rhel|rocky|almalinux|ol)
                check_ok "RHEL-kompatibles Betriebssystem erkannt (${PRETTY_NAME:-${ID}})"
                ;;
            *)
                check_fail "Unterstützt werden Debian und CentOS/RHEL (gefunden: ${PRETTY_NAME:-unbekannt})"
                ;;
        esac
    else
        check_fail "/etc/os-release nicht gefunden"
    fi

    if [[ "$(uname -m)" == "x86_64" ]]; then
        check_ok "Systemarchitektur x86_64"
    else
        check_fail "x86_64 erforderlich (gefunden: $(uname -m))"
    fi

    if command -v systemctl >/dev/null 2>&1; then
        check_ok "systemd ist installiert"
    else
        check_fail "systemd wurde nicht gefunden"
    fi

    if command -v nix >/dev/null 2>&1; then
        check_ok "Nix ist installiert"

        if nix --extra-experimental-features "nix-command flakes" \
            flake --help >/dev/null 2>&1; then
            check_ok "Nix Flakes sind verfügbar"
        else
            check_fail "Nix Flakes sind nicht verfügbar"
        fi
    else
        check_fail "Nix wurde nicht gefunden"
    fi

    if id "${APP_USER}" >/dev/null 2>&1; then
        check_ok "Webserver-Benutzer ${APP_USER}:${APP_GROUP} existiert"
    else
        check_fail "Weder www-data noch nginx als Webserver-Benutzer gefunden"
    fi

    if command -v nginx >/dev/null 2>&1; then
        check_ok "nginx ist installiert"

        if systemctl is-active --quiet nginx; then
            check_ok "nginx ist aktiv"
        else
            check_warning "nginx ist derzeit nicht aktiv"
        fi

        if nginx -t >/dev/null 2>&1; then
            check_ok "nginx-Konfiguration ist gültig"
        else
            check_warning "nginx-Konfiguration ist nicht gültig"
        fi
    else
        check_warning "nginx ist nicht installiert"
    fi

    if command -v git >/dev/null 2>&1; then
        check_ok "Git ist installiert"
    else
        check_warning "Git wurde nicht gefunden"
    fi

    local required_files=(
        "flake.nix"
        "flake.lock"
        "composer.json"
        "composer.lock"
        "public/index.php"
        "config/config.php"
        "database/cweide_empty.db"
        "deployment/php-fpm.conf"
        "deployment/cweide.service"
        "deployment/nginx-cweide.conf"
    )

    local file

    for file in "${required_files[@]}"; do
        if [[ -f "${PROJECT_ROOT}/${file}" ]]; then
            check_ok "Datei vorhanden: ${file}"
        else
            check_fail "Datei fehlt: ${file}"
        fi
    done

    if command -v ss >/dev/null 2>&1; then
        if ss -ltn | grep -qE '(^|[[:space:]])[^[:space:]]*:9000[[:space:]]'; then
            if systemctl is-active --quiet "${SERVICE_NAME}"; then
                check_ok "Port 9000 wird bereits vom laufenden cweide-Dienst verwendet"
            else
                check_fail "Port 9000 ist bereits belegt"
            fi
        else
            check_ok "Port 9000 ist verfügbar"
        fi
    else
        check_warning "ss nicht vorhanden - Port 9000 konnte nicht geprüft werden"
    fi

    if id "${APP_USER}" >/dev/null 2>&1; then
        if runuser -u "${APP_USER}" -- test -r "${PROJECT_ROOT}/public/index.php"; then
            check_ok "Projektdateien sind für ${APP_USER} lesbar"
        else
            check_warning "Projektdateien sind für ${APP_USER} möglicherweise nicht lesbar"
        fi
    fi

    echo
    echo "----------------------------------------"
    echo "Prüfung abgeschlossen"
    echo "Fehler:    ${CHECK_FAILURES}"
    echo "Warnungen: ${CHECK_WARNINGS}"
    echo "----------------------------------------"
    echo

    if (( CHECK_FAILURES > 0 )); then
        return 1
    fi

    return 0
}

# ==================================================
# Nix-Pakete bauen
# ==================================================

build_packages() {

    cd "${PROJECT_ROOT}"

    info "PHP wird über Nix gebaut ..."

    PHP_OUTPUT="$(
        nix --extra-experimental-features "nix-command flakes" \
            build .#php --no-link --print-out-paths
    )"

    PHP_BIN="${PHP_OUTPUT}/bin/php"

    if [[ ! -x "${PHP_BIN}" ]]; then
        error "PHP-Binary wurde nicht gefunden."
    fi

    if ! "${PHP_BIN}" -r '
        exit(
            extension_loaded("pdo_sqlite") &&
            extension_loaded("sqlite3") ? 0 : 1
        );
    '; then
        error "PHP benötigt die Erweiterungen pdo_sqlite und sqlite3."
    fi

    success "PHP 8.4 inklusive SQLite-Erweiterungen ist verfügbar."

    info "Composer wird über Nix gebaut ..."

    COMPOSER_OUTPUT="$(
        nix --extra-experimental-features "nix-command flakes" \
            build .#composer --no-link --print-out-paths
    )"

    COMPOSER_BIN="${COMPOSER_OUTPUT}/bin/composer"

    if [[ ! -x "${COMPOSER_BIN}" ]]; then
        error "Composer-Binary wurde nicht gefunden."
    fi

    success "Composer ist verfügbar."

    info "Produktions-PHP-FPM wird über Nix gebaut ..."

    FPM_OUTPUT="$(
        nix --extra-experimental-features "nix-command flakes" \
            build .#php-fpm-runtime --no-link --print-out-paths
    )"

    if [[ ! -x "${FPM_OUTPUT}/bin/cweide-php-fpm" ]]; then
        error "PHP-FPM-Startprogramm wurde nicht gefunden."
    fi

    success "PHP-FPM ist verfügbar."
}

# ==================================================
# Environment-Datei bearbeiten
# ==================================================

ensure_env_setting() {
    local key="$1"
    local value="$2"
    local temporary_file

    if [[ ! -f "${ENV_FILE}" ]]; then
        error "Konfigurationsdatei fehlt: ${ENV_FILE}"
    fi

    temporary_file="$(mktemp "${ENV_DIRECTORY}/cweide.env.tmp.XXXXXX")"

    awk -v key="${key}" -v value="${value}" '
        BEGIN {
            prefix = key "="
            found = 0
        }

        index($0, prefix) == 1 {
            if (!found) {
                print prefix value
                found = 1
            }
            next
        }

        {
            print
        }

        END {
            if (!found) {
                print prefix value
            }
        }
    ' "${ENV_FILE}" > "${temporary_file}"

    chown root:root "${temporary_file}"
    chmod 0600 "${temporary_file}"
    mv -f "${temporary_file}" "${ENV_FILE}"
}

# ==================================================
# API-Token erzeugen und erhalten
# ==================================================

ensure_api_token() {

    require_root

    if [[ ! -f "${ENV_FILE}" ]]; then
        error "Konfigurationsdatei fehlt: ${ENV_FILE}"
    fi

    local current_token

    current_token="$(
        sed -n 's/^CWEIDE_API_TOKEN=//p' "${ENV_FILE}" | tail -n 1
    )"

    current_token="${current_token#\'}"
    current_token="${current_token%\'}"
    current_token="${current_token#\"}"
    current_token="${current_token%\"}"

    if [[ -n "${current_token}" ]]; then
        info "Vorhandener API-Token bleibt erhalten."
        chown root:root "${ENV_FILE}"
        chmod 0600 "${ENV_FILE}"
        return 0
    fi

    if [[ -z "${PHP_BIN}" ]]; then
        local php_output

        php_output="$(
            nix --extra-experimental-features "nix-command flakes" \
                build .#php --no-link --print-out-paths
        )"

        PHP_BIN="${php_output}/bin/php"
    fi

    local new_token

    new_token="$("${PHP_BIN}" -r 'echo bin2hex(random_bytes(32));')"

    if [[ ! "${new_token}" =~ ^[a-f0-9]{64}$ ]]; then
        error "API-Token konnte nicht sicher erzeugt werden."
    fi

    ensure_env_setting "CWEIDE_API_TOKEN" "${new_token}"

    success "Neuer API-Token wurde erzeugt und gespeichert."
}

# ==================================================
# Zugangsdaten einrichten
# ==================================================

configure_credentials() {

    local username
    local password
    local password_confirm
    local password_hash
    local temporary_file
    local answer

    if [[ -f "${ENV_FILE}" ]]; then

        echo
        echo "Es existiert bereits eine Konfigurationsdatei:"
        echo "${ENV_FILE}"
        echo

        read -r -p "Zugangsdaten neu einrichten? [j/N]: " answer

        case "${answer}" in
            j|J|ja|Ja|JA)
                ;;
            *)
                info "Vorhandene Zugangsdaten bleiben erhalten."
                return
                ;;
        esac
    fi

    echo
    echo "Einrichtung des cweide-Zugangs"
    echo "--------------------------------"

    read -r -p "Benutzername [admin]: " username
    username="${username:-admin}"

    if [[ ! "${username}" =~ ^[a-zA-Z0-9._-]+$ ]]; then
        error "Der Benutzername enthält ungültige Zeichen."
    fi

    while true; do

        read -r -s -p "Passwort (mindestens 12 Zeichen): " password
        echo

        if [[ "${#password}" -lt 12 ]]; then
            echo "Das Passwort muss mindestens 12 Zeichen lang sein."
            continue
        fi

        read -r -s -p "Passwort wiederholen: " password_confirm
        echo

        if [[ "${password}" != "${password_confirm}" ]]; then
            echo "Die Passwörter stimmen nicht überein."
            continue
        fi

        break
    done

    info "Passwort-Hash wird erzeugt ..."

    password_hash="$(
        printf '%s' "${password}" |
            "${PHP_BIN}" -r \
                'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'
    )"

    unset password
    unset password_confirm

    if [[ -z "${password_hash}" ]]; then
        error "Passwort-Hash konnte nicht erzeugt werden."
    fi

    install -d -o root -g root -m 0700 "${ENV_DIRECTORY}"

    temporary_file="${ENV_DIRECTORY}/cweide.env.tmp.$$"

    umask 077

    {
        printf 'CWEIDE_AUTH_USERNAME=%s\n' "${username}"
        printf "CWEIDE_AUTH_PASSWORD_HASH='%s'\n" "${password_hash}"
        printf 'CWEIDE_ENVIRONMENT=production\n'
        printf 'CWEIDE_DEBUG=false\n'
        printf 'CWEIDE_DATABASE_PATH=%s\n' "${DATABASE_FILE}"
        printf 'CWEIDE_BACKUP_DIRECTORY=%s\n' "${BACKUP_DIRECTORY}"
    } > "${temporary_file}"

    chown root:root "${temporary_file}"
    chmod 0600 "${temporary_file}"

    mv -f "${temporary_file}" "${ENV_FILE}"

    success "Zugangsdaten wurden eingerichtet."
}

# ==================================================
# Datenbank-Backup
# ==================================================

create_backup() {

    require_root

    if [[ ! -f "${DATABASE_FILE}" ]]; then
        error "Datenbank nicht gefunden: ${DATABASE_FILE}"
    fi

    if [[ -z "${PHP_BIN}" ]]; then
        local php_output

        php_output="$(
            nix --extra-experimental-features "nix-command flakes" \
                build .#php --no-link --print-out-paths
        )"

        PHP_BIN="${php_output}/bin/php"
    fi

    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 \
        "${BACKUP_DIRECTORY}"

    local timestamp
    local backup_file

    timestamp="$(date '+%Y-%m-%d_%H-%M-%S')"
    backup_file="${BACKUP_DIRECTORY}/cweide-${timestamp}.db"

    info "Datenbank wird gesichert ..."

    CWeideSource="${DATABASE_FILE}" \
    CWeideDestination="${backup_file}" \
        "${PHP_BIN}" -r '
            $source = new SQLite3(getenv("CWeideSource"), SQLITE3_OPEN_READONLY);
            $destination = new SQLite3(getenv("CWeideDestination"));

            if (!$source->backup($destination)) {
                fwrite(STDERR, "SQLite-Backup fehlgeschlagen.\n");
                exit(1);
            }

            $destination->close();
            $source->close();
        '

    chown "${APP_USER}:${APP_GROUP}" "${backup_file}"
    chmod 0640 "${backup_file}"

    success "Backup erstellt:"
    echo "${backup_file}"
}

# ==================================================
# systemd-Dienstdatei mit erkanntem Benutzer installieren
# ==================================================

install_service_file() {
    local temporary_file

    if [[ ! -f "${PROJECT_ROOT}/deployment/cweide.service" ]]; then
        error "systemd-Vorlage fehlt: deployment/cweide.service"
    fi

    if ! grep -q '^User=' "${PROJECT_ROOT}/deployment/cweide.service" ||
       ! grep -q '^Group=' "${PROJECT_ROOT}/deployment/cweide.service"; then
        error "deployment/cweide.service muss User= und Group= enthalten."
    fi

    temporary_file="$(mktemp)"

    sed \
        -e "s|^User=.*|User=${APP_USER}|" \
        -e "s|^Group=.*|Group=${APP_GROUP}|" \
        "${PROJECT_ROOT}/deployment/cweide.service" > "${temporary_file}"

    install -o root -g root -m 0644 "${temporary_file}" "${SYSTEMD_SERVICE}"
    rm -f "${temporary_file}"
}

# ==================================================
# Installation
# ==================================================

install_cweide() {

    require_root

    if ! check_system; then
        error "Systemprüfung fehlgeschlagen. Bitte zuerst die Fehler beheben."
    fi

    cd "${PROJECT_ROOT}"

    info "Installation von cweide"
    echo "Projektverzeichnis: ${PROJECT_ROOT}"

    build_packages

    configure_credentials

    info "Verzeichnisse werden eingerichtet ..."

    install -d -o root -g root -m 0755 "${NIX_DIRECTORY}"
    install -d -o root -g root -m 0700 "${ENV_DIRECTORY}"
    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${DATA_DIRECTORY}"
    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${BACKUP_DIRECTORY}"

    ensure_env_setting "CWEIDE_DATABASE_PATH" "${DATABASE_FILE}"
    ensure_env_setting "CWEIDE_BACKUP_DIRECTORY" "${BACKUP_DIRECTORY}"

    # API-Token erzeugen, falls noch keiner vorhanden ist.
    ensure_api_token

    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 \
        "${STORAGE_DIRECTORY}"

    for directory in \
        backups \
        cache \
        logs \
        login-attempts
    do
        install -d \
            -o "${APP_USER}" \
            -g "${APP_GROUP}" \
            -m 0750 \
            "${STORAGE_DIRECTORY}/${directory}"
    done

    info "Datenbank wird überprüft ..."

    if systemctl is-active --quiet "${SERVICE_NAME}"; then
        systemctl stop "${SERVICE_NAME}"
    fi

    if [[ ! -f "${DATABASE_FILE}" ]]; then
        if [[ -f "${LEGACY_DATABASE_FILE}" ]]; then
            info "Vorhandene Datenbank aus dem Projektverzeichnis wird übernommen ..."

            CWeideSource="${LEGACY_DATABASE_FILE}" \
            CWeideDestination="${DATABASE_FILE}" \
                "${PHP_BIN}" -r '
                    $source = new SQLite3(getenv("CWeideSource"), SQLITE3_OPEN_READONLY);
                    $destination = new SQLite3(getenv("CWeideDestination"));

                    if (!$source->backup($destination)) {
                        fwrite(STDERR, "Übernahme der vorhandenen Datenbank fehlgeschlagen.\n");
                        exit(1);
                    }

                    $destination->close();
                    $source->close();
                '

            success "Vorhandene Datenbank wurde übernommen; die Quelldatei bleibt als Rückfallebene erhalten."
        else
            cp "${EMPTY_DATABASE}" "${DATABASE_FILE}"
            success "Leere Datenbank wurde angelegt."
        fi
    else
        success "Vorhandene produktive Datenbank bleibt erhalten."
    fi

    chown "${APP_USER}:${APP_GROUP}" "${DATABASE_FILE}"
    chmod 0640 "${DATABASE_FILE}"

    if [[ -d "${LEGACY_BACKUP_DIRECTORY}" ]]; then
        find "${LEGACY_BACKUP_DIRECTORY}" -maxdepth 1 -type f -name 'cweide-*.db' \
            -exec cp -n -t "${BACKUP_DIRECTORY}" -- {} +
    fi

    chown -R "${APP_USER}:${APP_GROUP}" "${BACKUP_DIRECTORY}"
    chmod -R u+rwX,g+rX,o-rwx "${BACKUP_DIRECTORY}"

    info "Storage-Berechtigungen werden gesetzt ..."

    chown -R "${APP_USER}:${APP_GROUP}" "${STORAGE_DIRECTORY}"
    chmod -R u+rwX,g+rX,o-rwx "${STORAGE_DIRECTORY}"

    info "Composer-Abhängigkeiten werden installiert ..."

    "${COMPOSER_BIN}" install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --optimize-autoloader \
        --working-dir="${PROJECT_ROOT}"

    success "Composer-Abhängigkeiten wurden installiert."

    info "PHP-FPM wird eingerichtet ..."

    if [[ -e "${FPM_LINK}" && ! -L "${FPM_LINK}" ]]; then
        error "${FPM_LINK} existiert bereits und ist kein Symlink."
    fi

    ln -sfn "${FPM_OUTPUT}" "${FPM_LINK}"

    if [[ ! -x "${FPM_LINK}/bin/cweide-php-fpm" ]]; then
        error "PHP-FPM-Startprogramm wurde nicht gefunden."
    fi

    info "systemd-Dienst wird installiert ..."

    install_service_file

    systemctl daemon-reload
    systemctl enable "${SERVICE_NAME}"
    systemctl restart "${SERVICE_NAME}"

    success "cweide wurde installiert."

    show_status
}

# ==================================================
# Aktualisierung
# ==================================================

update_cweide() {

    require_root
    require_command git

    cd "${PROJECT_ROOT}"

    if [[ ! -d "${PROJECT_ROOT}/.git" ]]; then
        error "Das Projektverzeichnis ist kein Git-Repository."
    fi

    if [[ -n "$(git status --porcelain)" ]]; then
        error "Das Git-Arbeitsverzeichnis ist nicht sauber. Bitte Änderungen zuerst sichern."
    fi

    if ! git rev-parse --abbrev-ref '@{upstream}' >/dev/null 2>&1; then
        error "Für den aktuellen Git-Branch ist kein Upstream konfiguriert."
    fi

    local service_was_stopped=0

    info "Datenbankpfad wird geprüft ..."

    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${DATA_DIRECTORY}"
    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${BACKUP_DIRECTORY}"

    if [[ ! -f "${DATABASE_FILE}" && -f "${LEGACY_DATABASE_FILE}" ]]; then
        if systemctl is-active --quiet "${SERVICE_NAME}"; then
            systemctl stop "${SERVICE_NAME}"
            service_was_stopped=1
            trap 'systemctl start "${SERVICE_NAME}" || true' ERR
        fi

        if [[ -z "${PHP_BIN}" ]]; then
            local php_output

            php_output="$(
                nix --extra-experimental-features "nix-command flakes" \
                    build .#php --no-link --print-out-paths
            )"

            PHP_BIN="${php_output}/bin/php"
        fi

        CWeideSource="${LEGACY_DATABASE_FILE}" \
        CWeideDestination="${DATABASE_FILE}" \
            "${PHP_BIN}" -r '
                $source = new SQLite3(getenv("CWeideSource"), SQLITE3_OPEN_READONLY);
                $destination = new SQLite3(getenv("CWeideDestination"));

                if (!$source->backup($destination)) {
                    fwrite(STDERR, "Übernahme der bisherigen Datenbank fehlgeschlagen.\n");
                    exit(1);
                }

                $destination->close();
                $source->close();
            '

        chown "${APP_USER}:${APP_GROUP}" "${DATABASE_FILE}"
        chmod 0640 "${DATABASE_FILE}"

        success "Datenbank wurde nach ${DATABASE_FILE} übernommen."
    fi

    if [[ ! -f "${DATABASE_FILE}" ]]; then
        error "Produktive Datenbank fehlt: ${DATABASE_FILE}. Bitte zuerst install ausführen."
    fi

    if [[ -d "${LEGACY_BACKUP_DIRECTORY}" ]]; then
        find "${LEGACY_BACKUP_DIRECTORY}" -maxdepth 1 -type f -name 'cweide-*.db' \
            -exec cp -n -t "${BACKUP_DIRECTORY}" -- {} +
    fi

    info "Vor der Aktualisierung wird ein Datenbank-Backup erstellt ..."

    create_backup

    if systemctl is-active --quiet "${SERVICE_NAME}"; then
        systemctl stop "${SERVICE_NAME}"
        service_was_stopped=1
    fi

    if (( service_was_stopped )); then
        trap 'systemctl start "${SERVICE_NAME}" || true' ERR
    fi

    info "Git-Repository wird aktualisiert ..."

    git pull --ff-only

    build_packages

    info "Composer-Abhängigkeiten werden aktualisiert ..."

    "${COMPOSER_BIN}" install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --optimize-autoloader \
        --working-dir="${PROJECT_ROOT}"

    install -d -o root -g root -m 0755 "${NIX_DIRECTORY}"
    install -d -o root -g root -m 0700 "${ENV_DIRECTORY}"
    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${DATA_DIRECTORY}"
    install -d -o "${APP_USER}" -g "${APP_GROUP}" -m 0750 "${BACKUP_DIRECTORY}"

    ensure_env_setting "CWEIDE_DATABASE_PATH" "${DATABASE_FILE}"
    ensure_env_setting "CWEIDE_BACKUP_DIRECTORY" "${BACKUP_DIRECTORY}"

    # Bei älteren Installationen ohne API-Token einen erzeugen.
    ensure_api_token

    info "PHP-FPM-Paket wird aktualisiert ..."

    if [[ -e "${FPM_LINK}" && ! -L "${FPM_LINK}" ]]; then
        error "${FPM_LINK} existiert und ist kein Symlink."
    fi

    ln -sfn "${FPM_OUTPUT}" "${FPM_LINK}"

    info "systemd-Dienstdatei wird aktualisiert ..."

    install_service_file

    systemctl daemon-reload
    systemctl restart "${SERVICE_NAME}"

    service_was_stopped=0
    trap - ERR

    success "Aktualisierung abgeschlossen."

    echo
    echo "Bitte gegebenenfalls ausstehende Datenbankmigrationen"
    echo "über die cweide-Anwendung ausführen."
    echo

    show_status
}

# ==================================================
# Status
# ==================================================

show_status() {

    echo
    echo "========================================"
    echo " cweide - Status"
    echo "========================================"
    echo

    if systemctl is-active --quiet "${SERVICE_NAME}"; then
        success "PHP-FPM ist aktiv"
    else
        warning "PHP-FPM ist nicht aktiv"
    fi

    systemctl --no-pager --full status "${SERVICE_NAME}" || true

    echo

    if command -v nginx >/dev/null 2>&1; then
        if systemctl is-active --quiet nginx; then
            success "nginx ist aktiv"
        else
            warning "nginx ist nicht aktiv"
        fi
    else
        warning "nginx ist nicht installiert"
    fi

    echo
}

# ==================================================
# Dienste
# ==================================================

restart_cweide() {
    require_root
    systemctl restart "${SERVICE_NAME}"
    success "cweide wurde neu gestartet."
    show_status
}

stop_cweide() {
    require_root
    systemctl stop "${SERVICE_NAME}"
    success "cweide wurde gestoppt."
}

show_logs() {
    require_command journalctl
    journalctl -u "${SERVICE_NAME}" -n 100 --no-pager
}

# ==================================================
# Datenbankinformationen
# ==================================================

show_database() {

    require_root

    echo
    echo "========================================"
    echo " cweide - Datenbank"
    echo "========================================"
    echo

    echo "Pfad: ${DATABASE_FILE}"

    if [[ -f "${DATABASE_FILE}" ]]; then
        echo "Größe: $(du -h "${DATABASE_FILE}" | cut -f1)"
        echo "Besitzer: $(stat -c '%U:%G' "${DATABASE_FILE}")"
        echo "Berechtigungen: $(stat -c '%a' "${DATABASE_FILE}")"
    else
        echo "Status: Datenbank nicht vorhanden"
    fi

    echo
    echo "Backup-Verzeichnis: ${BACKUP_DIRECTORY}"

    if [[ -d "${BACKUP_DIRECTORY}" ]]; then
        echo "Vorhandene Backups:"
        find "${BACKUP_DIRECTORY}" -maxdepth 1 -type f \
            -name 'cweide-*.db' -printf '  %f\n' | sort
    else
        echo "Noch keine Backups vorhanden."
    fi

    echo
}

# ==================================================
# Passwort ändern
# ==================================================

change_password() {

    require_root

    if [[ ! -f "${ENV_FILE}" ]]; then
        error "Konfigurationsdatei nicht gefunden: ${ENV_FILE}"
    fi

    local php_output

    php_output="$(
        nix --extra-experimental-features "nix-command flakes" \
            build .#php --no-link --print-out-paths
    )"

    PHP_BIN="${php_output}/bin/php"

    local username
    local password
    local password_confirm
    local password_hash

    echo
    echo "Änderung der cweide-Zugangsdaten"
    echo "--------------------------------"

    read -r -p "Neuer Benutzername: " username

    if [[ ! "${username}" =~ ^[a-zA-Z0-9._-]+$ ]]; then
        error "Der Benutzername enthält ungültige Zeichen."
    fi

    while true; do
        read -r -s -p "Neues Passwort (mindestens 12 Zeichen): " password
        echo

        if [[ "${#password}" -lt 12 ]]; then
            echo "Das Passwort muss mindestens 12 Zeichen lang sein."
            continue
        fi

        read -r -s -p "Passwort wiederholen: " password_confirm
        echo

        if [[ "${password}" != "${password_confirm}" ]]; then
            echo "Die Passwörter stimmen nicht überein."
            continue
        fi

        break
    done

    password_hash="$(
        printf '%s' "${password}" |
            "${PHP_BIN}" -r \
                'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'
    )"

    unset password
    unset password_confirm

    if [[ -z "${password_hash}" ]]; then
        error "Passwort-Hash konnte nicht erzeugt werden."
    fi

    # Nur die beiden Zugangsdaten ändern. Alle übrigen Einstellungen,
    # insbesondere der API-Token, bleiben erhalten.
    ensure_env_setting "CWEIDE_AUTH_USERNAME" "${username}"
    ensure_env_setting "CWEIDE_AUTH_PASSWORD_HASH" "'${password_hash}'"

    systemctl restart "${SERVICE_NAME}"

    success "Zugangsdaten wurden geändert."
}

# ==================================================
# Version
# ==================================================

show_version() {

    echo
    echo "cweide"

    if command -v git >/dev/null 2>&1 && [[ -d "${PROJECT_ROOT}/.git" ]]; then
        echo "Git-Version: $(git -C "${PROJECT_ROOT}" describe --tags --always 2>/dev/null || echo unbekannt)"
        echo "Git-Branch:  $(git -C "${PROJECT_ROOT}" branch --show-current 2>/dev/null || echo unbekannt)"
    else
        echo "Git-Version: nicht verfügbar"
    fi

    echo "PHP-FPM:     ${FPM_LINK}"

    if [[ -L "${FPM_LINK}" ]]; then
        echo "Nix-Paket:   $(readlink -f "${FPM_LINK}")"
    else
        echo "Nix-Paket:   nicht installiert"
    fi

    echo
}

# ==================================================
# API-Token verwalten
# ==================================================

manage_api_token() {

    require_root

    if [[ ! -f "${ENV_FILE}" ]]; then
        error "Konfigurationsdatei nicht gefunden: ${ENV_FILE}"
    fi

    ensure_api_token

    echo
    success "API-Token ist in ${ENV_FILE} konfiguriert."
    echo "Der Token wird aus Sicherheitsgründen nicht im Terminal angezeigt."
    echo
}

# ==================================================
# Befehlsauswahl
# ==================================================

detect_app_account || true

COMMAND="${1:---help}"

case "${COMMAND}" in

    -h|--help|help)
        show_help
        ;;

    check)
        check_system
        ;;

    install)
        install_cweide
        ;;

    status)
        show_status
        ;;

    restart)
        restart_cweide
        ;;

    stop)
        stop_cweide
        ;;

    logs)
        show_logs
        ;;

    update)
        update_cweide
        ;;

    database)
        show_database
        ;;

    backup)
        create_backup
        ;;

  password)
        change_password
        ;;

    api-token)
        manage_api_token
        ;;

    version)
        ;;

    *)
        echo "Unbekannter Befehl: ${COMMAND}" >&2
        show_help
        exit 1
        ;;

esac
