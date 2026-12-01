<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Single source of truth for the Kenya National Examinations Council
 * (KNEC) grading system used across the application.
 */
final class KenyanGradingSystem
{
    /**
     * KCSE grade distribution: [lower bound, upper bound, grade].
     */
    private const RANGES = [
        [75, 100, 'A'],
        [70, 74, 'A-'],
        [65, 69, 'B+'],
        [60, 64, 'B'],
        [55, 59, 'B-'],
        [50, 54, 'C+'],
        [45, 49, 'C'],
        [40, 44, 'C-'],
        [35, 39, 'D+'],
        [0, 34, 'D'],
    ];

    /**
     * Mean grade ranking (lower value = better grade).
     */
    private const RANKS = [
        'A' => 1, 'A-' => 2, 'B+' => 3, 'B' => 4, 'B-' => 5,
        'C+' => 6, 'C' => 7, 'C-' => 8, 'D+' => 9, 'D' => 10,
    ];

    public static function gradeFor(?float $marks): string
    {
        if ($marks === null) {
            return '-';
        }

        foreach (self::RANGES as [$lower, $upper, $grade]) {
            if ($marks >= $lower && $marks <= $upper) {
                return $grade;
            }
        }

        return 'D';
    }

    public static function rank(string $grade): int
    {
        return self::RANKS[$grade] ?? 10;
    }

    /**
     * Compute the mean grade from a set of individual subject grades.
     */
    public static function meanGrade(iterable $grades): string
    {
        /** @var Collection $grades */
        $grades = collect($grades)->filter(fn (?string $g) => isset(self::RANKS[$g]));

        if ($grades->isEmpty()) {
            return '-';
        }

        $mean = (int) round($grades->sum(fn (string $g) => self::rank($g)) / $grades->count());
        $mean = max(1, min(10, $mean));

        $flipped = array_flip(self::RANKS);

        return $flipped[$mean] ?? '-';
    }
}
