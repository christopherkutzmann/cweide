<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Repositories\AssignmentRepository;
use App\Services\AnalysisService;
use App\Services\GvCalculator;

class AnalysisController
{
    private AnalysisService $analysisService;

    public function __construct()
    {
        $pdo = Database::connect();

        $assignmentRepository = new AssignmentRepository($pdo);
        $calculator = new GvCalculator();

        $this->analysisService = new AnalysisService(
            $assignmentRepository,
            $calculator
        );
    }

    public function index(): void
    {
        $fieldId = filter_input(INPUT_GET, 'fieldId', FILTER_VALIDATE_INT);

        $startDate = $_GET['startDate'] ?? null;
        $endDate = $_GET['endDate'] ?? null;

        $periods = [];

        if ($fieldId !== false && $fieldId !== null && $fieldId > 0) {
            $periods = $this->analysisService->analyzeField(
                $fieldId,
                $startDate ?: null,
                $endDate ?: null
            );
        }

        echo '<h1>Flächenauswertung</h1>';

        echo '<pre>';
        print_r($periods);
        echo '</pre>';
    }
}