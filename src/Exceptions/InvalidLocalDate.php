<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value or set of components does not form a valid calendar date.
 */
final class InvalidLocalDate extends InvalidArgumentException
{
    /**
     * Creates an InvalidLocalDate signaling a text that is not a calendar date in the YYYY-MM-DD format.
     *
     * @param string $value The refused text. Its control and non-ASCII bytes are escaped in the message.
     * @return InvalidLocalDate The composed exception describing the refused text.
     */
    public static function becauseValueIsInvalid(string $value): InvalidLocalDate
    {
        $template = 'The value <%s> is not a valid local date.';

        return new InvalidLocalDate(message: sprintf($template, addcslashes($value, "\0..\37\177..\377")));
    }

    /**
     * Creates an InvalidLocalDate signaling a shift that leaves the supported range of dates.
     *
     * @return InvalidLocalDate The composed exception describing the supported range.
     */
    public static function becauseShiftIsOutOfRange(): InvalidLocalDate
    {
        return new InvalidLocalDate(message: 'The shifted date falls outside the supported range 0001 to 9999.');
    }

    /**
     * Creates an InvalidLocalDate signaling a year, a month, and a day that no calendar date has.
     *
     * @param int $year The year given.
     * @param int $month The month given.
     * @param int $day The day of the month given.
     * @return InvalidLocalDate The composed exception describing the three components.
     */
    public static function becauseComponentsAreInvalid(int $year, int $month, int $day): InvalidLocalDate
    {
        $template = 'Year <%d>, month <%d>, and day <%d> do not form a valid calendar date.';

        return new InvalidLocalDate(message: sprintf($template, $year, $month, $day));
    }

    /**
     * Creates an InvalidLocalDate signaling an instant whose date in a timezone is outside the supported range.
     *
     * @return InvalidLocalDate The composed exception describing the supported range.
     */
    public static function becauseProjectionIsOutOfRange(): InvalidLocalDate
    {
        return new InvalidLocalDate(message: 'The projected date falls outside the supported range 0001 to 9999.');
    }
}
