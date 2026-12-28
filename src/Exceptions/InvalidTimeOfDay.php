<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;
use TinyBlocks\Time\TimeOfDay;

/**
 * Raised when a TimeOfDay value is malformed or its components fall outside the valid ranges.
 */
final class InvalidTimeOfDay extends InvalidArgumentException
{
    /**
     * Creates an InvalidTimeOfDay signaling a text that is not written as a time of day.
     *
     * @param string $value The refused text. Its control and non-ASCII bytes are escaped in the message.
     * @return InvalidTimeOfDay The composed exception describing the refused text.
     */
    public static function becauseFormatIsInvalid(string $value): InvalidTimeOfDay
    {
        $template = 'Time of day <%s> must be in HH:MM format.';

        return new InvalidTimeOfDay(message: sprintf($template, addcslashes($value, "\0..\37\177..\377")));
    }

    /**
     * Creates an InvalidTimeOfDay signaling an hour that no day has.
     *
     * @param int $hour The hour given.
     * @return InvalidTimeOfDay The composed exception describing the refused hour.
     */
    public static function becauseHourIsOutOfRange(int $hour): InvalidTimeOfDay
    {
        $template = 'Hour must be between 0 and 23, got <%d>.';

        return new InvalidTimeOfDay(message: sprintf($template, $hour));
    }

    /**
     * Creates an InvalidTimeOfDay signaling an end that does not come after its start on the same day.
     *
     * @param TimeOfDay $from The start given.
     * @param TimeOfDay $to The end given.
     * @return InvalidTimeOfDay The composed exception describing the two times.
     */
    public static function becauseEndIsNotAfterStart(TimeOfDay $from, TimeOfDay $to): InvalidTimeOfDay
    {
        $template = 'End time <%s> must be after start time <%s>.';

        return new InvalidTimeOfDay(message: sprintf($template, $to->toString(), $from->toString()));
    }

    /**
     * Creates an InvalidTimeOfDay signaling a minute that no hour has.
     *
     * @param int $minute The minute given.
     * @return InvalidTimeOfDay The composed exception describing the refused minute.
     */
    public static function becauseMinuteIsOutOfRange(int $minute): InvalidTimeOfDay
    {
        $template = 'Minute must be between 0 and 59, got <%d>.';

        return new InvalidTimeOfDay(message: sprintf($template, $minute));
    }
}
