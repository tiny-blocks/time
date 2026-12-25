<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeZone;

final readonly class CivilMoment
{
    private const int LONGEST_OVERLAP_IN_SECONDS = 86400;

    private function __construct(private DateTimeZone $zone, private DateTimeImmutable $occurrence)
    {
    }

    public static function from(DateTimeZone $zone, string $civil): CivilMoment
    {
        return new CivilMoment(zone: $zone, occurrence: new DateTimeImmutable(datetime: $civil, timezone: $zone));
    }

    public function toEarliestUnixSeconds(): int
    {
        $offset = $this->occurrence->getOffset();
        $seconds = $this->occurrence->getTimestamp();
        $dayBefore = DateTimeImmutable::createFromTimestamp($seconds - self::LONGEST_OVERLAP_IN_SECONDS);
        $previousOffset = $this->zone->getOffset($dayBefore);
        $earlierSeconds = ($seconds + $offset - $previousOffset);

        $happensOnce = $previousOffset === $offset
            || $this->zone->getOffset(DateTimeImmutable::createFromTimestamp($earlierSeconds)) !== $previousOffset;

        return $happensOnce ? $seconds : $earlierSeconds;
    }
}
