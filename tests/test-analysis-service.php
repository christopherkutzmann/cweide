<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\AssignmentRepository;
use App\Services\AnalysisService;
use App\Services\GvCalculator;

$service = new AnalysisService(
    new AssignmentRepository(),
    new GvCalculator()
);

$assignments = $service->getFieldAssignments(6);

echo 'Belegungen für Fläche 6: '
    . count($assignments)
    . PHP_EOL;

$gv = $service->calculateUnitGv(
    1,
    '2020-10-06',
    new DateTimeImmutable('2022-10-06')
);

echo 'GV-Wert des Rindes am 06.10.2022: '
    . $gv
    . PHP_EOL;