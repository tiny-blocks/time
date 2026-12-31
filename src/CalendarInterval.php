<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateInterval;

/**
 * Interval in calendar units, such as one month and two days, whose length depends on the date it is added to.
 *
 * <p>Use {@see Duration} for a quantity of seconds.</p>
 */
final readonly class CalendarInterval
{
    private const string WEEKDAY = '/(next|last|this|previous)\s+week\b|weekday|sun|mon(?!th)|tue|wed|thu|fri|sat/i';
    private const array SHORTENED = [
        '/\.?0+S\z/'         => 'S',
        '/(?<=[A-Z])0[A-Z]/' => '',
        '/T\z/'              => '',
        '/P\z/'              => 'PT0S'
    ];
    private const string ELAPSED_DAYS = '%rP%aDT%hH%iM';
    private const string CALENDAR_UNITS = '%rP%yY%mM%dDT%hH%iM';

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
        $relativeText = (get_object_vars($this->interval)['date_string'] ?? null);

        if (is_string($relativeText) && preg_match(self::WEEKDAY, $relativeText) === 1) {
            return $relativeText;
        }

        $hasMonths = ($this->interval->y !== 0 || $this->interval->m !== 0);
        $isDifference = is_int($this->interval->days);
        $units = $this->interval->format(($isDifference && $hasMonths) ? self::ELAPSED_DAYS : self::CALENDAR_UNITS);
        $template = '%s%.6FS';
        $text = sprintf($template, $units, ($this->interval->s + $this->interval->f));

        return (preg_replace(array_keys(self::SHORTENED), self::SHORTENED, $text) ?? $text);
    }
}
