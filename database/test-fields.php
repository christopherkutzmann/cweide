<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\FieldRepository;

$repository = new FieldRepository();

$fields = $repository->findAll();

echo "Gefundene Flächen: " . count($fields) . "\n\n";

foreach ($fields as $field) {
    printf(
        "%-25s %10.2f m²\n",
        $field->number ?? '(ohne Nummer)',
        $field->area
    );
}

echo "\nTest einer einzelnen Fläche:\n";

$field = $repository->findById(6);

if ($field !== null) {
    echo "ID: " . $field->id . "\n";
    echo "Nummer: " . $field->number . "\n";
    echo "Fläche: " . $field->area . " m²\n";
} else {
    echo "Fläche nicht gefunden.\n";
}