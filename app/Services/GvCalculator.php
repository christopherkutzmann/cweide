<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

class GvCalculator
{
    /**
     * Berechnet die Großvieheinheiten anhand der Tierart
     * und des Alters am Berechnungsdatum
     */
    public function calculate(
        int $kind,
        ?string $birthDate,
        ?DateTimeInterface $calculationDate = null
    ): float {
        if ($birthDate === null || $birthDate === '') {
            return 0.0;
        }

        $birth = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            substr($birthDate, 0, 10)
        );

        if ($birth === false) {
            throw new InvalidArgumentException(
                'Ungültiges Geburtsdatum: ' . $birthDate
            );
        }

        $date = $calculationDate === null
            ? new DateTimeImmutable('today')
            : DateTimeImmutable::createFromInterface($calculationDate);

        $months = $this->getCompletedMonths($birth, $date);

        return match ($kind) {
            1 => match (true) {
                $months < 6 => 0.4,
                $months < 24 => 0.6,
                default => 1.0,
            },

            2 => $months < 12 ? 0.75 : 1.0,

            3 => $months < 12 ? 0.1 : 0.3,

            default => 0.0,
        };
    }

    /**
     * Berechnet die Anzahl vollständig abgeschlossener Monate
     */
    private function getCompletedMonths(
        DateTimeImmutable $date1,
        DateTimeImmutable $date2
    ): int {
        $early = $date1 <= $date2 ? $date1 : $date2;
        $late = $date1 <= $date2 ? $date2 : $date1;

        $months =
            ((int) $late->format('Y') - (int) $early->format('Y')) * 12
            + ((int) $late->format('n') - (int) $early->format('n'));

        if ($this->addMonthsClamped($early, $months) > $late) {
            $months--;
        }

        return $months;
    }

    /**
     * Addiert Monate und berücksichtigt Monatsenden,
     * beispielsweise den 31. Januar + 1 Monat = 28. Februar
     */
    private function addMonthsClamped(
        DateTimeImmutable $date,
        int $months
    ): DateTimeImmutable {
        $monthIndex =
            (int) $date->format('Y') * 12
            + ((int) $date->format('n') - 1)
            + $months;

        $year = intdiv($monthIndex, 12);
        $month = ($monthIndex % 12) + 1;

        $lastDay = (int) (new DateTimeImmutable(
            sprintf('%04d-%02d-01', $year, $month)
        ))->format('t');

        $day = min((int) $date->format('j'), $lastDay);

        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d', $year, $month, $day)
        );
    }
}