<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Repositories\AssignmentRepository;

$repository = new AssignmentRepository();

$assignments = $repository->findAll();

echo "Gefundene Belegungen: " . count($assignments) . "\n";

$fieldAssignments = $repository->findByFieldId(6);

echo "Belegungen für Fläche 6: " . count($fieldAssignments) . "\n";

$details = $repository->findAllWithDetails();

echo "Belegungen mit Details: " . count($details) . "\n\n";

foreach (array_slice($details, 0, 5) as $assignment) {
    printf(
        "Fläche: %-20s Tier: %-12s Beginn: %s Ende: %s\n",
        $assignment['FieldNumber'] ?? '',
        $assignment['UnitTag'] ?? '',
        $assignment['StartDate'] ?? '-',
        $assignment['EndDate'] ?? '-'
    );
}