<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use TinyBlocks\Time\Exceptions\InvalidLocalDate;

final class IsoDate
{
    private const int LOWEST_SECONDS = -62135596800;
    private const int HIGHEST_SECONDS = 253402300799;
    private const int SECONDS_PER_DAY = 86400;
    private const string CANONICAL_FORMAT = 'Y-m-d';

    private function __construct()
    {
    }

    public static function shift(int $days, string $canonical): string
    {
        $shifted = (CivilSeconds::of(canonical: $canonical) + ($days * self::SECONDS_PER_DAY));

        return IsoDate::covers(seconds: $shifted)
            ? IsoDate::fromSeconds(seconds: (int)$shifted)
            : throw InvalidLocalDate::becauseShiftIsOutOfRange();
    }

    public static function covers(int|float $seconds): bool
    {
        return $seconds >= self::LOWEST_SECONDS && $seconds <= self::HIGHEST_SECONDS;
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
}
