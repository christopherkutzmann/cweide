<?php

declare(strict_types=1);

namespace App\Models;

class AnalysisPeriod
{
    public function __construct(
        public string $startDate,
        public string $endDate,
        public int $duration,
        public int $unitCount,
        public float $sumGv,
        public float $gvDays,
        public string $detailUnitCount,
        public array $unitTags
    ) { }
}