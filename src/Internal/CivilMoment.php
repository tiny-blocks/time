<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeZone;

final readonly class CivilMoment
{
    private const int LONGEST_OVERLAP_IN_SECONDS = 86400;

    private function __construct(private DateTimeZone $zone, private int $civilSeconds)
    {
    }

    public static function from(DateTimeZone $zone, int $civilSeconds): CivilMoment
    {
        return new CivilMoment(zone: $zone, civilSeconds: $civilSeconds);
    }

    public function occurrenceAt(int $offset): ?int
    {
        $seconds = ($this->civilSeconds - $offset);
        $happensAtOffset = $this->zone->getOffset(DateTimeImmutable::createFromTimestamp($seconds)) === $offset;

        return $happensAtOffset ? $seconds : null;
    }

    public function toEarliestUnixSeconds(): int
    {
        $before = DateTimeImmutable::createFromTimestamp($this->civilSeconds - self::LONGEST_OVERLAP_IN_SECONDS);
        $offset = $this->zone->getOffset($before);
        $earliest = ($this->civilSeconds - $offset);
        $nextOffset = $this->zone->getOffset(DateTimeImmutable::createFromTimestamp($earliest));

        return $nextOffset === $offset
            ? $earliest
            : ($this->occurrenceAt(offset: $nextOffset) ?? $earliest);
    }
}
