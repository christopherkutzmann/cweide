<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';

if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

use App\Core\Router;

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

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);