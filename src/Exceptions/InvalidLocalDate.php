<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value or set of components does not form a valid calendar date.
 */
final class InvalidLocalDate extends InvalidArgumentException
{
    public static function becauseValueIsInvalid(string $value): InvalidLocalDate
    {
        $template = 'The value <%s> is not a valid local date.';

        return new InvalidLocalDate(message: sprintf($template, $value));
    }

    public static function becauseShiftIsOutOfRange(): InvalidLocalDate
    {
        return new InvalidLocalDate(message: 'The shifted date falls outside the supported range 0001 to 9999.');
    }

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
