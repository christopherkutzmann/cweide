<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\GvCalculator;
use DateTimeImmutable;

$calculator = new GvCalculator();

$tests = [
    ['Rind unter 6 Monaten', 1, '2025-01-15', '2025-07-14', 0.4],
    ['Rind genau 6 Monate', 1, '2025-01-15', '2025-07-15', 0.6],
    ['Rind genau 24 Monate', 1, '2025-01-15', '2027-01-15', 1.0],

    ['Pferd unter 12 Monaten', 2, '2025-01-15', '2026-01-14', 0.75],
    ['Pferd genau 12 Monate', 2, '2025-01-15', '2026-01-15', 1.0],

    ['Schaf unter 12 Monaten', 3, '2025-01-15', '2026-01-14', 0.1],
    ['Schaf genau 12 Monate', 3, '2025-01-15', '2026-01-15', 0.3],

    ['Unbekannte Tierart', 99, '2025-01-15', '2026-01-15', 0.0],
    ['Geburtsdatum fehlt', 1, null, '2026-01-15', 0.0],
];

$passed = 0;

foreach ($tests as [$name, $kind, $birth, $date, $expected]) {
    $result = $calculator->calculate(
        $kind,
        $birth,
        new DateTimeImmutable($date)
    );

    $success = abs($result - $expected) < 0.000001;

    echo ($success ? '[OK]   ' : '[FEHLER] ')
        . $name
        . ' | Erwartet: ' . $expected
        . ' | Ergebnis: ' . $result
        . PHP_EOL;

    if (!$success) {
        exit(1);
    }

    $passed++;
}

echo PHP_EOL . "$passed Tests erfolgreich!" . PHP_EOL;