<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';

if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

use App\Core\Router;
use App\Controllers\AnalysisController;
use App\Controllers\FieldController;
use App\Controllers\UnitController;
use App\Controllers\AssignmentController;

$router = new Router();

// Startseite
$router->get('/', function (): void {
    echo '<h1>CWeide</h1>';
    echo '<p>Die Anwendung ist erfolgreich gestartet.</p>';
});

// Testseite
$router->get('/test', function (): void {
    echo '<h1>Router funktioniert!</h1>';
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

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);