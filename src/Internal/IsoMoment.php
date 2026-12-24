<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Timezone;

final class IsoMoment
{
    private const int HIGHEST_SECONDS = 253402300799;
    private const string CANONICAL_FORMAT = 'Y-m-d\TH:i:s.uP';

    private function __construct()
    {
    }

    public static function shift(int $seconds, DateTimeImmutable $datetime): DateTimeImmutable
    {
        $origin = $datetime->getTimestamp();
        $lowestShift = (PHP_INT_MIN - $origin);
        $highestShift = (self::HIGHEST_SECONDS - $origin);

        if ($seconds < $lowestShift || $seconds > $highestShift) {
            throw InvalidInstant::becauseMomentIsOutOfRange();
        }

        return $datetime->setTimestamp($origin + $seconds)->setMicrosecond($datetime->getMicrosecond());
    }

    public static function restore(string $canonical): DateTimeImmutable
    {
        $datetime = new DateTimeImmutable(datetime: $canonical);

        return $datetime->setTimezone(Timezone::utc()->toDateTimeZone());
    }

    public static function canonicalize(DateTimeImmutable $datetime): string
    {
        if ($datetime->getTimestamp() > self::HIGHEST_SECONDS) {
            throw InvalidInstant::becauseMomentIsOutOfRange();
        }

        return $datetime->setTimezone(Timezone::utc()->toDateTimeZone())->format(self::CANONICAL_FORMAT);
    }
}
