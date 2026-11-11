<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Repositories\AssignmentRepository;
use App\Services\AnalysisService;
use App\Services\GvCalculator;
use App\Repositories\FieldRepository;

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
        $fieldRepository = new FieldRepository();
        $fields = $fieldRepository->findActive();

        $fieldId = filter_input(INPUT_GET, 'fieldId', FILTER_VALIDATE_INT);

        $startDate = $_GET['startDate'] ?? '';
        $endDate = $_GET['endDate'] ?? '';

        $periods = [];

        if ($fieldId !== false && $fieldId !== null && $fieldId > 0) {
            $periods = $this->analysisService->analyzeField(
                $fieldId,
                $startDate !== '' ? $startDate : null,
                $endDate !== '' ? $endDate : null
            );
        }

        require __DIR__ . '/../Views/Analysis/index.php';
    }
}