<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeZone;
use TinyBlocks\Time\Exceptions\InvalidLocalDate;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\TimeOfDay;

final readonly class ZonedMoment
{
    private const int SECONDS_PER_DAY = 86400;
    private const int SECONDS_PER_HOUR = 3600;
    private const int SECONDS_PER_MINUTE = 60;

    private function __construct(
        private DateTimeZone $zone,
        private int $offset,
        private int $seconds,
        private int $secondOfDay,
        private int $microseconds
    ) {
    }

    public static function from(DateTimeZone $zone, string $canonical): ZonedMoment
    {
        $seconds = IsoMoment::secondsOf(canonical: $canonical);
        $offset = $zone->getOffset(DateTimeImmutable::createFromTimestamp($seconds));
        $secondsFromMidnight = ((($seconds % self::SECONDS_PER_DAY) + $offset) % self::SECONDS_PER_DAY);

        return new ZonedMoment(
            zone: $zone,
            offset: $offset,
            seconds: $seconds,
            secondOfDay: (($secondsFromMidnight + self::SECONDS_PER_DAY) % self::SECONDS_PER_DAY),
            microseconds: IsoMoment::microsecondsOf(canonical: $canonical)
        );
    }

    public function date(): LocalDate
    {
        $civilSeconds = ($this->seconds + $this->offset);

        return IsoDate::covers(seconds: $civilSeconds)
            ? LocalDate::fromString(value: IsoDate::fromSeconds(seconds: $civilSeconds))
            : throw InvalidLocalDate::becauseProjectionIsOutOfRange();
    }

    public function movedTo(LocalDate $date): string
    {
        $civilSeconds = (CivilSeconds::of(canonical: $date->toIso8601()) + $this->secondOfDay);
        $moment = CivilMoment::from(zone: $this->zone, civilSeconds: $civilSeconds);

        return IsoMoment::compose(
            seconds: ($moment->occurrenceAt(offset: $this->offset) ?? $moment->toEarliestUnixSeconds()),
            microseconds: $this->microseconds
        );
    }

    public function timeOfDay(): TimeOfDay
    {
        return TimeOfDay::from(
            hour: intdiv($this->secondOfDay, self::SECONDS_PER_HOUR),
            minute: intdiv(($this->secondOfDay % self::SECONDS_PER_HOUR), self::SECONDS_PER_MINUTE)
        );
    }
}
