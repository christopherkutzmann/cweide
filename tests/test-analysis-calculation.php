<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\AssignmentRepository;
use App\Services\AnalysisService;
use App\Services\GvCalculator;

$service = new AnalysisService(
    new AssignmentRepository(),
    new GvCalculator()
);

// Fläche 6 auswerten
$periods = $service->analyzeField(6);

echo "Auswertungsperioden: " . count($periods) . PHP_EOL;
echo PHP_EOL;

foreach ($periods as $period) {
    echo sprintf(
        "%s bis %s | %d Tage | %d Tiere | %.1f GV | %.1f GV-Tage | %s\n",
        $period->startDate,
        $period->endDate,
        $period->duration,
        $period->unitCount,
        $period->sumGv,
        $period->gvDays,
        $period->detailUnitCount
    );
}

$periods = $service->analyzeField(
    6,
    '2021-09-20',
    '2021-10-05'
);

echo "\nGefilterte Auswertung: " . count($periods) . " Perioden\n";

foreach ($periods as $period) {
    echo "{$period->startDate} bis {$period->endDate}"
        . " | {$period->duration} Tage"
        . " | {$period->unitCount} Tiere"
        . " | {$period->sumGv} GV\n";
}