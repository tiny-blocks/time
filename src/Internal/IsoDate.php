<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use TinyBlocks\Time\Exceptions\InvalidLocalDate;

final class IsoDate
{
    private const int LOWEST_YEAR = 1;
    private const int HIGHEST_YEAR = 9999;
    private const int LOWEST_SECONDS = -62135596800;
    private const int HIGHEST_SECONDS = 253402300799;
    private const int MONTHS_PER_YEAR = 12;
    private const int SECONDS_PER_DAY = 86400;
    private const string CANONICAL_FORMAT = 'Y-m-d';

    private function __construct()
    {
    }

    public static function shift(int $days, string $canonical): string
    {
        $shifted = (CivilSeconds::of(canonical: $canonical) + ($days * self::SECONDS_PER_DAY));

        return IsoDate::covers(seconds: $shifted)
            ? IsoDate::fromSeconds(seconds: $shifted)
            : throw InvalidLocalDate::becauseShiftIsOutOfRange();
    }

    public static function covers(int|float $seconds): bool
    {
        return $seconds >= self::LOWEST_SECONDS && $seconds <= self::HIGHEST_SECONDS;
    }

    public static function shiftYears(int $years, string $canonical): string
    {
        $year = (int)$canonical;

        if ($years < (self::LOWEST_YEAR - $year) || $years > (self::HIGHEST_YEAR - $year)) {
            throw InvalidLocalDate::becauseShiftIsOutOfRange();
        }

        return CalendarDay::clamp(
            year: ($year + $years),
            month: (int)substr($canonical, 5),
            day: (int)substr($canonical, 8)
        );
    }

    public static function daysBetween(string $from, string $to): int
    {
        return intdiv(
            (CivilSeconds::of(canonical: $to) - CivilSeconds::of(canonical: $from)),
            self::SECONDS_PER_DAY
        );
    }

    public static function fromSeconds(int $seconds): string
    {
        return gmdate(self::CANONICAL_FORMAT, $seconds);
    }

    public static function shiftMonths(int $months, string $canonical): string
    {
        $current = (((int)$canonical * self::MONTHS_PER_YEAR) + ((int)substr($canonical, 5) - 1));
        $lowest = (self::LOWEST_YEAR * self::MONTHS_PER_YEAR);
        $highest = (((self::HIGHEST_YEAR + 1) * self::MONTHS_PER_YEAR) - 1);

        if ($months < ($lowest - $current) || $months > ($highest - $current)) {
            throw InvalidLocalDate::becauseShiftIsOutOfRange();
        }

        $shifted = ($current + $months);

        return CalendarDay::clamp(
            year: intdiv($shifted, self::MONTHS_PER_YEAR),
            month: (($shifted % self::MONTHS_PER_YEAR) + 1),
            day: (int)substr($canonical, 8)
        );
    }
}
