<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\UnitRepository;

$repository = new UnitRepository();

$units = $repository->findAll();

echo "Gefundene Einheiten: " . count($units) . "\n\n";

foreach ($units as $unit) {
    printf(
        "ID: %-4d Tag: %-12s Kind: %d Geburt: %s\n",
        $unit->id,
        $unit->tag ?? '(ohne Tag)',
        $unit->kind,
        $unit->birthDate ?? '-'
    );
}

echo "\nEinheiten nach Tierart:\n";

foreach ([1, 2] as $kind) {
    $units = $repository->findByKind($kind);

    echo "Kind $kind: " . count($units) . " Einheiten\n";
}