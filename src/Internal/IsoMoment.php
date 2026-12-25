<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Timezone;

final class IsoMoment
{
    private const string SECONDS_FORMAT = 'Y-m-d\TH:i:s';
    private const int HIGHEST_SECONDS = 253402300799;

    private function __construct()
    {
    }

    public static function shift(int $seconds, string $canonical): string
    {
        return IsoMoment::compose(
            seconds: (IsoMoment::secondsOf(canonical: $canonical) + $seconds),
            microseconds: IsoMoment::microsecondsOf(canonical: $canonical)
        );
    }

    public static function compare(string $left, string $right): int
    {
        return str_starts_with($left, '-')
            ? (IsoMoment::restore(canonical: $left) <=> IsoMoment::restore(canonical: $right))
            : ($left <=> $right);
    }

    public static function compose(int|float $seconds, int $microseconds): string
    {
        if (is_float($seconds) || $seconds > self::HIGHEST_SECONDS) {
            throw InvalidInstant::becauseMomentIsOutOfRange();
        }

        $template = '%s.%06d+00:00';

        return sprintf($template, gmdate(self::SECONDS_FORMAT, $seconds), $microseconds);
    }

    public static function restore(string $canonical): DateTimeImmutable
    {
        return new DateTimeImmutable(
            datetime: substr($canonical, 0, -6),
            timezone: Timezone::utc()->toDateTimeZone()
        );
    }

    public static function secondsOf(string $canonical): int
    {
        return str_starts_with($canonical, '-')
            ? IsoMoment::restore(canonical: $canonical)->getTimestamp()
            : CivilSeconds::of(canonical: $canonical);
    }

    public static function canonicalize(DateTimeImmutable $datetime): string
    {
        return IsoMoment::compose(seconds: $datetime->getTimestamp(), microseconds: $datetime->getMicrosecond());
    }

    public static function microsecondsOf(string $canonical): int
    {
        return (int)substr($canonical, -12);
    }

    public static function secondsBetween(string $from, string $to): int
    {
        $isBackward = IsoMoment::compare(left: $from, right: $to) === 1;
        [$earlier, $later] = $isBackward ? [$to, $from] : [$from, $to];
        $hasUnfinishedSecond = IsoMoment::microsecondsOf(canonical: $later)
            < IsoMoment::microsecondsOf(canonical: $earlier);
        $unfinishedSeconds = $hasUnfinishedSecond ? 1 : 0;
        $lastSecond = (IsoMoment::secondsOf(canonical: $later) - $unfinishedSeconds);

        return Seconds::from(value: ($lastSecond - IsoMoment::secondsOf(canonical: $earlier)))->value;
    }
}
