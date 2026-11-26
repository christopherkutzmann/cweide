<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';

// API-Anfrage erkennen
$isApiRequest = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) === '/api/database';

// Session-Sicherheit
if (!$isApiRequest) {
    $isProduction = ($config['app']['environment'] ?? 'development') === 'production';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isProduction,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if ($config['app']['debug'] ?? false) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

use App\Core\Router;
use App\Core\Auth;
use App\Core\Csrf;
use App\Controllers\AnalysisController;
use App\Controllers\FieldController;
use App\Controllers\UnitController;
use App\Controllers\AssignmentController;
use App\Controllers\AuthController;
use App\Controllers\DatabaseController;
use App\Controllers\ApiDatabaseController;

$router = new Router();

// Startseite
$router->get('/', function (): void {
    require __DIR__ . '/../app/Views/Home/index.php';
});

// Analyse
$router->get('/analysis', function (): void {
    $controller = new AnalysisController();
    $controller->index();
});

// Weidenübersicht
$router->get('/field', function (): void {
    $controller = new FieldController();
    $controller->index();
});

// Archivierte Weiden anzeigen
$router->get('/field/archived', function (): void {
    $controller = new FieldController();
    $controller->archived();
});

// Weide im Detail
$router->get('/field/details', function (): void {
    $controller = new FieldController();
    $controller->details();
});

// Neue Weide anzeigen
$router->get('/field/create', function (): void {
    $controller = new FieldController();
    $controller->create();
});

// Neue Weide speichern
$router->post('/field/store', function (): void {
    $controller = new FieldController();
    $controller->store();
});

// Weide bearbeiten – Formular anzeigen
$router->get('/field/edit', function (): void {
    $controller = new FieldController();
    $controller->edit();
});

// Änderungen an einer Weide speichern
$router->post('/field/update', function (): void {
    $controller = new FieldController();
    $controller->update();
});

// Weide archivieren
$router->post('/field/archive', function (): void {
    $controller = new FieldController();
    $controller->archive();
});

// Weide reaktivieren
$router->post('/field/unarchive', function (): void {
    $controller = new FieldController();
    $controller->unarchive();
});

// Weide endgültig löschen
$router->post('/field/delete', function (): void {
    $controller = new FieldController();
    $controller->delete();
});

// Tierübersicht
$router->get('/unit', function (): void {
    $controller = new UnitController();
    $controller->index();
});

$router->get('/unit/details', function (): void {
    $controller = new UnitController();
    $controller->details();
});

$router->get('/unit/create', function (): void {
    $controller = new UnitController();
    $controller->create();
});

$router->post('/unit/store', function (): void {
    $controller = new UnitController();
    $controller->store();
});

$router->get('/unit/edit', function (): void {
    $controller = new UnitController();
    $controller->edit();
});

$router->post('/unit/update', function (): void {
    $controller = new UnitController();
    $controller->update();
});

$router->post('/unit/delete', function (): void {
    $controller = new UnitController();
    $controller->delete();
});

// Beweidungsübersicht
$router->get('/assignment', function (): void {
    $controller = new AssignmentController();
    $controller->index();
});

$router->get('/assignment/create', function (): void {
    $controller = new AssignmentController();
    $controller->create();
});

$router->post('/assignment/store', function (): void {
    $controller = new AssignmentController();
    $controller->store();
});

$router->get('/assignment/details', function (): void {
    $controller = new AssignmentController();
    $controller->details();
});

// Beweidung bearbeiten
$router->get('/assignment/edit', function (): void {
    $controller = new AssignmentController();
    $controller->edit();
});

// Änderungen an einer Beweidung speichern
$router->post('/assignment/update', function (): void {
    $controller = new AssignmentController();
    $controller->update();
});

// Beweidung löschen
$router->post('/assignment/delete', function (): void {
    $controller = new AssignmentController();
    $controller->delete();
});

// Anmeldung anzeigen und verarbeiten
$router->get('/login', function (): void {
    $controller = new AuthController();
    $controller->login();
});

$router->post('/login', function (): void {
    $controller = new AuthController();
    $controller->login();
});

// Abmelden
$router->post('/logout', function (): void {
    $controller = new AuthController();
    $controller->logout();
});

// Datenbankverwaltung
$router->get('/database', function (): void {
    $controller = new DatabaseController();
    $controller->index();
});

$router->get('/database/download', function (): void {
    $controller = new DatabaseController();
    $controller->download();
});

// Ausstehende Datenbankmigrationen ausführen
$router->post('/database/migrate', function (): void {
    $controller = new DatabaseController();
    $controller->migrate();
});

// API: Datenbank herunterladen
$router->get('/api/database', function (): void {
    $controller = new ApiDatabaseController();
    $controller->download();
});

// Zugriffsschutz
$path = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

if (!is_string($path) || $path === '') {
    $path = '/';
}

$publicRoutes = [
    '/login',
    '/api/database',
];

if (!in_array($path, $publicRoutes, true) && !Auth::check()) {
    header('Location: /login');
    exit;
}

// CSRF-Schutz
if (!$isApiRequest && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['_csrf_token'] ?? null;

    if (!Csrf::verify(
        is_string($csrfToken) ? $csrfToken : null
    )) {
        http_response_code(403);
        exit('Ungültige oder abgelaufene Anfrage. Bitte Seite neu laden.');
    }
}

// Dispatch
$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);
