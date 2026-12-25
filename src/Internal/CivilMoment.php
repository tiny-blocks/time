<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeZone;

final readonly class CivilMoment
{
    private const string CIVIL_FORMAT = 'Y-m-d H:i:s';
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
        $earliest = $this->occurrenceAt(offset: $this->zone->getOffset($before));

        return ($earliest ?? new DateTimeImmutable(
            datetime: gmdate(self::CIVIL_FORMAT, $this->civilSeconds),
            timezone: $this->zone
        )->getTimestamp());
    }
}
