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
* Erstellt die täglichen Auswertungen einer Fläche
* und fasst identische aufeinanderfolgende Tage zusammen.
*
* @return AnalysisPeriod[]
*/
public function analyzeField(
int $fieldId,
?string $filterStartDate = null,
?string $filterEndDate = null
): array {
$assignments = $this->assignments->findForAnalysis(
$fieldId,
$filterStartDate,
$filterEndDate
);

if (count($assignments) === 0) {
return [];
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
return [];
}

$periods = [];
$currentPeriod = null;

for (
$day = $startDate;
$day <= $endDate;
$day = $day->modify('+1 day')
) {
$dayString = $day->format('Y-m-d');

$unitCount = 0;
$sumGv = 0.0;
$unitTags = [];
$singleGvs = [];

foreach ($assignments as $assignment) {
$assignmentStart = substr($assignment['StartDate'], 0, 10);
$assignmentEnd = substr($assignment['EndDate'], 0, 10);

if (
$dayString < $assignmentStart ||
$dayString > $assignmentEnd
) {
continue;
}

$gv = $this->calculator->calculate(
(int) $assignment['UnitKind'],
$assignment['UnitBirthDate'],
$day
);

$unitCount++;
$sumGv += $gv;
$singleGvs[] = $gv;

$tag = $assignment['UnitTag'] ?? '';
$unitTags[] = $tag . ' (' . $gv . ' GV)';
}

$checksum = $this->createChecksum(
$unitCount,
$sumGv,
$unitTags
);

if (
$currentPeriod !== null &&
$currentPeriod['checksum'] === $checksum
) {
$currentPeriod['endDate'] = $dayString;
continue;
}

if ($currentPeriod !== null) {
$periods[] = $this->createPeriod($currentPeriod);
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
$periods[] = $this->createPeriod($currentPeriod);
}

return $periods;
}

/**
* Erzeugt den Vergleichsschlüssel für zwei Tagesauswertungen.
*/
private function createChecksum(
int $unitCount,
float $sumGv,
array $unitTags
): string {
return $unitCount . '|'
. $sumGv . '|'
. implode(',', $unitTags);
}

/**
* Wandelt eine Tagesgruppe in eine Auswertungsperiode um.
*/
private function createPeriod(array $data): AnalysisPeriod
{
$start = new DateTimeImmutable($data['startDate']);
$end = new DateTimeImmutable($data['endDate']);

$duration = (int) $start->diff($end)->days + 1;

$groupedGvs = [];

foreach ($data['singleGvs'] as $gv) {
$key = (string) $gv;
$groupedGvs[$key] = ($groupedGvs[$key] ?? 0) + 1;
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
gvDays: round($data['sumGv'] * $duration, 1),
detailUnitCount: implode('; ', $details),
unitTags: $data['unitTags']
);
}
}