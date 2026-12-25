<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeImmutable;
use DateTimeZone;
use TinyBlocks\Time\Timezone;

final readonly class CivilMoment
{
    private const int LONGEST_OVERLAP_IN_SECONDS = 86400;

    private function __construct(private DateTimeZone $zone, private string $civil)
    {
    }

    public static function from(DateTimeZone $zone, string $civil): CivilMoment
    {
        return new CivilMoment(zone: $zone, civil: $civil);
    }

    public function toEarliestUnixSeconds(): int
    {
        $occurrence = new DateTimeImmutable(datetime: $this->civil, timezone: $this->zone);
        $offset = $occurrence->getOffset();
        $seconds = $occurrence->getTimestamp();
        $dayBefore = DateTimeImmutable::createFromTimestamp($seconds - self::LONGEST_OVERLAP_IN_SECONDS);
        $previousOffset = $this->zone->getOffset($dayBefore);
        $earlierSeconds = ($seconds + $offset - $previousOffset);

        $happensOnce = $previousOffset === $offset
            || $this->zone->getOffset(DateTimeImmutable::createFromTimestamp($earlierSeconds)) !== $previousOffset;

        return $happensOnce ? $seconds : $earlierSeconds;
    }

    public function toUnixSecondsPreferring(int $offset): int
    {
        $utc = Timezone::utc()->toDateTimeZone();
        $seconds = (new DateTimeImmutable(datetime: $this->civil, timezone: $utc)->getTimestamp() - $offset);
        $happensAtOffset = $this->zone->getOffset(DateTimeImmutable::createFromTimestamp($seconds)) === $offset;

        return $happensAtOffset ? $seconds : $this->toEarliestUnixSeconds();
    }
}
