<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

try {
    $db = Database::connect(':memory:');

    $result = $db->query('SELECT sqlite_version()')->fetchColumn();

    echo "Datenbankverbindung erfolgreich!\n";
    echo "SQLite-Version: " . $result . "\n";

} catch (PDOException $e) {
    echo "Datenbankfehler: " . $e->getMessage() . "\n";
    exit(1);
}
