<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a Seconds value cannot be produced because the result would violate its invariants.
 */
final class InvalidSeconds extends InvalidArgumentException
{
    /**
     * Creates an InvalidSeconds signaling a quantity of time below zero.
     *
     * @param int $value The negative number of seconds.
     * @return InvalidSeconds The composed exception describing the refused quantity.
     */
    public static function becauseIsNegative(int $value): InvalidSeconds
    {
        $template = 'Seconds must be non-negative, got <%d>.';

        return new InvalidSeconds(message: sprintf($template, $value));
    }

    /**
     * Creates an InvalidSeconds signaling a division by a quantity without any time.
     *
     * @return InvalidSeconds The composed exception describing the zero divisor.
     */
    public static function becauseDivisorIsZero(): InvalidSeconds
    {
        return new InvalidSeconds(message: 'Seconds cannot be divided by zero.');
    }

    /**
     * Creates an InvalidSeconds signaling a subtraction of more time than there is.
     *
     * @param int $current The number of seconds before the subtraction.
     * @param int $subtracted The number of seconds to subtract.
     * @return InvalidSeconds The composed exception describing the refused subtraction.
     */
    public static function becauseResultIsNegative(int $current, int $subtracted): InvalidSeconds
    {
        $template = 'Seconds subtraction would result in a negative value: <%d> - <%d>.';

        return new InvalidSeconds(message: sprintf($template, $current, $subtracted));
    }

    /**
     * Creates an InvalidSeconds signaling a total that an integer cannot hold.
     *
     * @return InvalidSeconds The composed exception describing the supported range.
     */
    public static function becauseTotalIsOutOfRange(): InvalidSeconds
    {
        return new InvalidSeconds(message: 'The total exceeds the highest number of seconds an integer holds.');
    }
}
