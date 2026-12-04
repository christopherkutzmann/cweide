<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AnalysisPeriod;
use App\Repositories\AssignmentRepository;
use DateTimeImmutable;

class AnalysisService
{
    public function __construct(
        private AssignmentRepository $assignments,
        private GvCalculator $calculator
    ) {
    }

    /**
     * Liefert alle Belegungen einer Fläche.
     */
    public function getFieldAssignments(int $fieldId): array
    {
        return $this->assignments->findByFieldId($fieldId);
    }

    /**
     * Berechnet den GV-Wert einer Einheit für ein bestimmtes Datum.
     */
    public function calculateUnitGv(
        int $kind,
        ?string $birthDate,
        DateTimeImmutable $date
    ): float {
        return $this->calculator->calculate(
            $kind,
            $birthDate,
            $date
        );
    }

    /**
     * Erstellt eine paginierte Auswertung.
     *
     * Zusammenhängende Tage werden anhand der tatsächlich anwesenden
     * Tiere und deren tagesaktuellem GV-Wert gruppiert.
     *
     * Mehrfach vorhandene Belegungen desselben Tieres werden dabei
     * nur einmal berücksichtigt.
     *
     * Ein neuer Zeitraum beginnt, sobald sich die Kombination aus
     * Tier-ID und dessen GV-Wert gegenüber dem Vortag verändert.
     *
     * @return array{
     *     periods: AnalysisPeriod[],
     *     total: int
     * }
     */
    public function analyzeFieldPage(
        ?int $fieldId,
        ?string $filterStartDate = null,
        ?string $filterEndDate = null,
        int $page = 1,
        int $perPage = 25
    ): array {
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $page = max(1, $page);

        $assignments = $this->assignments->findForAnalysis(
            $fieldId,
            $filterStartDate,
            $filterEndDate
        );

        if ($assignments === []) {
            return [
                'periods' => [],
                'total' => 0,
            ];
        }

        $startDate = $filterStartDate !== null
            ? new DateTimeImmutable($filterStartDate)
            : new DateTimeImmutable(
                substr($assignments[0]['StartDate'], 0, 10)
            );

        $endDate = $filterEndDate !== null
            ? new DateTimeImmutable($filterEndDate)
            : new DateTimeImmutable('today');

        if ($startDate > $endDate) {
            return [
                'periods' => [],
                'total' => 0,
            ];
        }

        $firstPeriod = (($page - 1) * $perPage) + 1;
        $lastPeriod = $page * $perPage;

        $total = 0;
        $periods = [];
        $currentPeriod = null;

        for (
            $day = $startDate;
            $day <= $endDate;
            $day = $day->modify('+1 day')
        ) {
            $dayString = $day->format('Y-m-d');

            /*
             * Tiere werden anhand ihrer UnitID gesammelt.
             * Dadurch wird ein Tier auch dann nur einmal gezählt,
             * wenn mehrere Belegungsdatensätze für denselben Tag
             * existieren.
             */
            $activeUnits = [];

            foreach ($assignments as $assignment) {
                $assignmentStart = substr(
                    $assignment['StartDate'],
                    0,
                    10
                );

                $assignmentEnd = substr(
                    $assignment['EndDate'],
                    0,
                    10
                );

                if (
                    $dayString < $assignmentStart ||
                    $dayString > $assignmentEnd
                ) {
                    continue;
                }

                $unitId = (int) $assignment['UnitID'];

                if (isset($activeUnits[$unitId])) {
                    continue;
                }

                $gv = $this->calculator->calculate(
                    (int) $assignment['UnitKind'],
                    $assignment['UnitBirthDate'],
                    $day
                );

                $activeUnits[$unitId] = [
                    'gv' => $gv,
                    'tag' => $assignment['UnitTag'] ?? '',
                    'startDate' => $assignmentStart,
                ];
            }

            /*
             * Einheitliche Reihenfolge der Tiere sicherstellen.
             * Die Reihenfolge nach UnitID ist für die Berechnung
             * des Checksum weiterhin relevant.
             */
            ksort($activeUnits, SORT_NUMERIC);

            $unitCount = count($activeUnits);
            $sumGv = 0.0;
            $singleGvs = [];
            $unitDetails = [];

            foreach ($activeUnits as $unit) {
                $sumGv += $unit['gv'];
                $singleGvs[] = $unit['gv'];

                $unitDetails[] = [
                    'startDate' => $unit['startDate'],
                    'tag' => $unit['tag'],
                    'gv' => $unit['gv'],
                ];
            }

            /*
             * Detail-Liste nach Aufweidedatum aufsteigend sortieren.
             * Bei gleichem Datum entscheidet die Tiernummer.
             */
            usort($unitDetails, function (array $a, array $b): int {
                $dateComparison = $b['startDate'] <=> $a['startDate'];

                if ($dateComparison !== 0) {
                    return $dateComparison;
                }

                return $a['tag'] <=> $b['tag'];
            });

            $unitTags = [];

            foreach ($unitDetails as $unit) {
                $date = new DateTimeImmutable(
                    $unit['startDate']
                );

                $unitTags[] = 'aufgeweidet am '
                    . $date->format('d.m.Y')
                    . ': '
                    . $unit['tag']
                    . ' ('
                    . $unit['gv']
                    . ' GV)';
            }

            /*
             * Für die Gruppierung sind sowohl die Tier-ID als auch
             * der tagesaktuelle GV-Wert relevant.
             *
             * Der GV-Wert kann sich im Laufe der Zeit verändern,
             * obwohl dasselbe Tier weiterhin auf der Weide steht.
             * Deshalb reicht eine Gruppierung ausschließlich anhand
             * der UnitIDs nicht aus.
             */
            $checksum = $this->createChecksum(
                $activeUnits
            );

            if (
                $currentPeriod !== null &&
                $currentPeriod['checksum'] === $checksum
            ) {
                $currentPeriod['endDate'] = $dayString;
                continue;
            }

            if ($currentPeriod !== null) {
                $total++;

                if (
                    $total >= $firstPeriod &&
                    $total <= $lastPeriod
                ) {
                    $periods[] = $this->createPeriod(
                        $currentPeriod
                    );
                }
            }

            $currentPeriod = [
                'startDate' => $dayString,
                'endDate' => $dayString,
                'unitCount' => $unitCount,
                'sumGv' => $sumGv,
                'singleGvs' => $singleGvs,
                'unitTags' => $unitTags,
                'checksum' => $checksum,
            ];
        }

        if ($currentPeriod !== null) {
            $total++;

            if (
                $total >= $firstPeriod &&
                $total <= $lastPeriod
            ) {
                $periods[] = $this->createPeriod(
                    $currentPeriod
                );
            }
        }

        return [
            'periods' => $periods,
            'total' => $total,
        ];
    }

    /**
     * Erstellt den Vergleichsschlüssel anhand der Tier-IDs
     * und deren tagesaktuellem GV-Wert.
     *
     * Dadurch wird ein neuer Auswertungszeitraum erzeugt,
     * sobald sich der GV-Wert eines Tieres verändert.
     *
     * @param array<int, array{
     *     gv: float,
     *     tag: string,
     *     startDate: string
     * }> $activeUnits
     */
    private function createChecksum(array $activeUnits): string
    {
        $parts = [];

        foreach ($activeUnits as $unitId => $unit) {
            $parts[] = $unitId . ':' . $unit['gv'];
        }

        return implode(',', $parts);
    }

    /**
     * Wandelt eine Tagesgruppe in eine Auswertungsperiode um.
     */
    private function createPeriod(array $data): AnalysisPeriod
    {
        $start = new DateTimeImmutable($data['startDate']);
        $end = new DateTimeImmutable($data['endDate']);

        // Beide Tage werden mitgezählt.
        $duration = (int) $start->diff($end)->days + 1;

        $groupedGvs = [];

        foreach ($data['singleGvs'] as $gv) {
            $key = (string) $gv;

            $groupedGvs[$key] =
                ($groupedGvs[$key] ?? 0) + 1;
        }

        $details = [];

        foreach ($groupedGvs as $gv => $count) {
            $details[] = $count . 'x ' . $gv . ' GV';
        }

        return new AnalysisPeriod(
            startDate: $data['startDate'],
            endDate: $data['endDate'],
            duration: $duration,
            unitCount: $data['unitCount'],
            sumGv: round($data['sumGv'], 1),
            gvDays: round(
                $data['sumGv'] * $duration,
                1
            ),
            detailUnitCount: implode('; ', $details),
            unitTags: $data['unitTags']
        );
    }
}