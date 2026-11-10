<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\AssignmentRepository;

$repository = new AssignmentRepository();

$assignments = $repository->findForAnalysis(6);

echo 'Belegungen: ' . count($assignments) . PHP_EOL;

if (count($assignments) > 0) {
    print_r($assignments[0]);
}