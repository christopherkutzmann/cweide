<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AssignmentRepository;
use App\Repositories\FieldRepository;
use App\Services\AnalysisService;
use App\Services\GvCalculator;

class AnalysisController
{
    private AnalysisService $analysisService;

    public function __construct()
    {
        $assignmentRepository = new AssignmentRepository();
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

        // Weide
        $fieldIdValue = $_GET['fieldId'] ?? '';

        if ($fieldIdValue === '') {
            $fieldId = null;
        } else {
            $fieldId = filter_var(
                $fieldIdValue,
                FILTER_VALIDATE_INT
            );

            if (
                $fieldId === false ||
                $fieldId <= 0
            ) {
                http_response_code(400);
                echo 'Ungültige Weiden-ID.';
                return;
            }
        }

        // Datumsfilter
        $today = new \DateTimeImmutable('today');

        $defaultStartDate = $today
            ->modify('-1 month')
            ->format('Y-m-d');

        $defaultEndDate = $today->format('Y-m-d');

        $startDate = $_GET['startDate'] ?? $defaultStartDate;
        $endDate = $_GET['endDate'] ?? $defaultEndDate;

        if (!is_string($startDate)) {
            $startDate = $defaultStartDate;
        }

        if (!is_string($endDate)) {
            $endDate = $defaultEndDate;
        }

        // Seitengröße
        $perPage = filter_var(
            $_GET['perPage'] ?? 25,
            FILTER_VALIDATE_INT
        );

        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        // Aktuelle Seite
        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if (
            $page === false ||
            $page === null ||
            $page < 1
        ) {
            $page = 1;
        }

        // Auswertung
        $result = $this->analysisService->analyzeFieldPage(
            $fieldId,
            $startDate !== '' ? $startDate : null,
            $endDate !== '' ? $endDate : null,
            $page,
            $perPage
        );

        $periods = $result['periods'];
        $total = $result['total'];

        $totalPages = max(
            1,
            (int) ceil($total / $perPage)
        );

        // Falls die angeforderte Seite nicht mehr existiert.
        if ($page > $totalPages) {
            $page = $totalPages;

            $result = $this->analysisService->analyzeFieldPage(
                $fieldId,
                $startDate !== '' ? $startDate : null,
                $endDate !== '' ? $endDate : null,
                $page,
                $perPage
            );

            $periods = $result['periods'];
        }

        require __DIR__ . '/../Views/Analysis/index.php';
    }
}