<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

/**
 * Raised when a Period cannot be constructed because its boundaries are not strictly ordered.
 */
final class InvalidPeriod extends InvalidArgumentException
{
    /**
     * Creates an InvalidPeriod signaling a period without any length.
     *
     * @return InvalidPeriod The composed exception describing the zero duration.
     */
    public static function becauseDurationIsZero(): InvalidPeriod
    {
        return new InvalidPeriod(message: 'Period duration must not be zero.');
    }

    /**
     * Creates an InvalidPeriod signaling a period that ends at its start or before it.
     *
     * @param Instant $from The start given.
     * @param Instant $to The end given.
     * @return InvalidPeriod The composed exception describing the two bounds.
     */
    public static function becauseStartIsNotBeforeEnd(Instant $from, Instant $to): InvalidPeriod
    {
        $end = $to->toIso8601(precision: Precision::Microseconds);
        $start = $from->toIso8601(precision: Precision::Microseconds);
        $template = 'Period start <%s> must be strictly before end <%s>.';

        return new InvalidPeriod(message: sprintf($template, $start, $end));
    }
}
