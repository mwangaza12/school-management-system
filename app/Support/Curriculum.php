<?php

namespace App\Support;

/**
 * Single source of truth for the Competency Based Education (CBE) structure
 * used by the Kenyan 2-6-3-3 system:
 *
 *  - Primary : PP1, PP2, Grade 1 .. Grade 6
 *  - Junior  : Grade 7, Grade 8, Grade 9   (JSS – CBC assessment levels)
 *  - Senior  : Grade 10, Grade 11, Grade 12 (KSHS – CBE/KCSE grading)
 *
 * The legacy 8-4-4 "Form 1..4" classes are mapped onto their CBE equivalents
 * so historical data keeps working during the transition.
 */
final class Curriculum
{
    public const STAGE_PRIMARY = 'primary';
    public const STAGE_JUNIOR  = 'junior';
    public const STAGE_SENIOR  = 'senior';

    /**
     * All class levels in school order.
     * value => [label, stage]
     */
    private const LEVELS = [
        'pp1'    => ['Pre-Primary 1 (PP1)', self::STAGE_PRIMARY],
        'pp2'    => ['Pre-Primary 2 (PP2)', self::STAGE_PRIMARY],
        'grade1' => ['Grade 1', self::STAGE_PRIMARY],
        'grade2' => ['Grade 2', self::STAGE_PRIMARY],
        'grade3' => ['Grade 3', self::STAGE_PRIMARY],
        'grade4' => ['Grade 4', self::STAGE_PRIMARY],
        'grade5' => ['Grade 5', self::STAGE_PRIMARY],
        'grade6' => ['Grade 6', self::STAGE_PRIMARY],
        'grade7' => ['Grade 7 (Junior)', self::STAGE_JUNIOR],
        'grade8' => ['Grade 8 (Junior)', self::STAGE_JUNIOR],
        'grade9' => ['Grade 9 (Junior)', self::STAGE_JUNIOR],
        'grade10' => ['Grade 10 (Senior)', self::STAGE_SENIOR],
        'grade11' => ['Grade 11 (Senior)', self::STAGE_SENIOR],
        'grade12' => ['Grade 12 (Senior)', self::STAGE_SENIOR],
    ];

    /**
     * Legacy 8-4-4 form year -> CBE grade level.
     */
    private const LEGACY_FORM_MAP = [
        1 => 'grade7',
        2 => 'grade8',
        3 => 'grade9',
        4 => 'grade12', // KCSE exit class
    ];

    public static function label(?string $level): string
    {
        return self::LEVELS[$level][0] ?? (string) $level;
    }

    public static function stage(?string $level): ?string
    {
        return self::LEVELS[$level][1] ?? null;
    }

    public static function isValid(?string $level): bool
    {
        return $level !== null && isset(self::LEVELS[$level]);
    }

    /**
     * Select options grouped by stage – ideal for Filament Selects.
     *
     * @return array<string, array<string, string>>
     */
    public static function options(): array
    {
        $grouped = [];

        foreach (self::LEVELS as $value => [$label, $stage]) {
            $grouped[self::stageLabel($stage)][$value] = $label;
        }

        return $grouped;
    }

    public static function stageLabel(string $stage): string
    {
        return match ($stage) {
            self::STAGE_PRIMARY => 'Primary',
            self::STAGE_JUNIOR  => 'Junior School (JSS)',
            self::STAGE_SENIOR  => 'Senior School (SHS)',
            default => ucfirst($stage),
        };
    }

    /**
     * @return array<int, string> all level keys in school order
     */
    public static function levels(): array
    {
        return array_keys(self::LEVELS);
    }

    /**
     * @return array<int, string> levels belonging to a given stage
     */
    public static function levelsForStage(string $stage): array
    {
        return array_keys(array_filter(
            self::LEVELS,
            fn (array $meta) => $meta[1] === $stage
        ));
    }

    /**
     * Flat value=>label options restricted to one CBE stage. Used by the
     * SaaS tenant forms so a Primary school can only create Primary classes,
     * a Junior school only JSS classes, etc.
     *
     * @return array<string, string>
     */
    public static function optionsForStage(string $stage): array
    {
        $options = [];

        foreach (self::levelsForStage($stage) as $level) {
            $options[$level] = self::label($level);
        }

        return $options;
    }

    /**
     * Resolve a legacy 8-4-4 form year (1..4) to its CBE level key.
     */
    public static function fromLegacyFormYear(int|string|null $year): ?string
    {
        return $year === null ? null : (self::LEGACY_FORM_MAP[(int) $year] ?? null);
    }

    /**
     * Reverse lookup: CBE level key -> legacy 8-4-4 form year (if any).
     */
    public static function legacyFormYearFor(string $level): ?int
    {
        $year = array_search($level, self::LEGACY_FORM_MAP, true);

        return $year === false ? null : (int) $year;
    }

    /**
     * Next level a learner progresses to (e.g. grade6 -> grade7).
     */
    public static function nextLevel(string $level): ?string
    {
        $levels = self::levels();
        $index = array_search($level, $levels);

        return $index === false || $index === count($levels) - 1
            ? null
            : $levels[$index + 1];
    }
}
