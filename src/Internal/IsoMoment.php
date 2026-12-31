<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use TinyBlocks\Time\Exceptions\InvalidInstant;

final class IsoMoment
{
    public const string EPOCH = '1970-01-01T00:00:00.000000+00:00';

    private const string UTC_ZONE = 'UTC';
    private const int YEAR_DIGITS = 4;
    private const string CIVIL_FORMAT = 'Y-m-d\TH:i:s';
    private const int HIGHEST_SECONDS = 253402300799;
    private const string CANONICAL_FORMAT = 'Y-m-d\TH:i:s.uP';
    private const int FRACTION_POSITION = -13;

    private function __construct()
    {
    }

    public static function at(int|float $seconds, string $canonical): string
    {
        if (is_float($seconds) || $seconds > self::HIGHEST_SECONDS) {
            throw InvalidInstant::becauseMomentIsOutOfRange();
        }

        return IsoMoment::written(seconds: $seconds, canonical: $canonical);
    }

    public static function shift(int $seconds, string $canonical): string
    {
        return IsoMoment::at(
            seconds: (IsoMoment::secondsOf(canonical: $canonical) + $seconds),
            canonical: $canonical
        );
    }

    public static function zoned(DateTimeZone $zone, string $canonical): string
    {
        return IsoMoment::restore(canonical: $canonical)->setTimezone($zone)->format(self::CANONICAL_FORMAT);
    }

    public static function covers(string $canonical): bool
    {
        return strpos($canonical, '-') <= self::YEAR_DIGITS;
    }

    public static function compare(string $left, string $right): int
    {
        return str_starts_with($left, '-')
            ? (IsoMoment::restore(canonical: $left) <=> IsoMoment::restore(canonical: $right))
            : ($left <=> $right);
    }

    public static function current(): string
    {
        return new DateTimeImmutable(timezone: TimezoneDatabase::zoneOf(identifier: self::UTC_ZONE))
            ->format(self::CANONICAL_FORMAT);
    }

    public static function restore(string $canonical): DateTimeImmutable
    {
        return new DateTimeImmutable(
            datetime: substr($canonical, 0, -6),
            timezone: TimezoneDatabase::zoneOf(identifier: self::UTC_ZONE)
        );
    }

    public static function written(int $seconds, string $canonical): string
    {
        return substr_replace($canonical, gmdate(self::CIVIL_FORMAT, $seconds), 0, self::FRACTION_POSITION);
    }

    public static function secondsOf(string $canonical): int
    {
        return str_starts_with($canonical, '-')
            ? IsoMoment::restore(canonical: $canonical)->getTimestamp()
            : CivilSeconds::of(canonical: $canonical);
    }

    public static function fromSeconds(int $seconds): string
    {
        return IsoMoment::at(seconds: $seconds, canonical: self::EPOCH);
    }

    public static function canonicalize(DateTimeInterface $dateTime): string
    {
        $template = '1970-01-01T00:00:00.%06d+00:00';

        return IsoMoment::at(
            seconds: $dateTime->getTimestamp(),
            canonical: sprintf($template, $dateTime->getMicrosecond())
        );
    }

    public static function secondsBetween(string $from, string $to): int
    {
        $isBackward = IsoMoment::compare(left: $from, right: $to) === 1;
        [$earlier, $later] = $isBackward ? [$to, $from] : [$from, $to];
        $hasUnfinishedSecond = substr($later, self::FRACTION_POSITION) < substr($earlier, self::FRACTION_POSITION);
        $unfinishedSeconds = $hasUnfinishedSecond ? 1 : 0;
        $lastSecond = (IsoMoment::secondsOf(canonical: $later) - $unfinishedSeconds);

        return Seconds::from(value: ($lastSecond - IsoMoment::secondsOf(canonical: $earlier)))->value;
    }
}
