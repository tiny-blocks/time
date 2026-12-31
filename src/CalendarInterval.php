<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateInterval;
use TinyBlocks\Time\Internal\IsoInterval;

/**
 * Interval in calendar units, such as one month and two days, whose length depends on the date it is added to.
 *
 * <p>Use {@see Duration} for a quantity of seconds.</p>
 */
final readonly class CalendarInterval
{
    private function __construct(private DateInterval $interval)
    {
    }

    /**
     * Creates a CalendarInterval from a native interval.
     *
     * @param DateInterval $interval The native interval.
     * @return CalendarInterval The created instance.
     */
    public static function fromDateInterval(DateInterval $interval): CalendarInterval
    {
        return new CalendarInterval(interval: $interval);
    }

    /**
     * Returns the CalendarInterval as an ISO 8601 duration, such as <code>P1M2DT30S</code>.
     *
     * <p>An interval that is the difference between two dates and spans months is written in days, the only unit with
     * one length. An interval created from a text about weekdays, such as <code>next monday</code>, has no ISO 8601
     * form, so its own text is returned.</p>
     *
     * @return string The duration without the units that are zero, and <code>PT0S</code> when all of them are.
     */
    public function toString(): string
    {
        return IsoInterval::from(interval: $this->interval);
    }
}
