<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value cannot be decoded into a valid Instant or a moment falls outside the supported range.
 */
final class InvalidInstant extends InvalidArgumentException
{
    /**
     * Creates an InvalidInstant signaling that the moment is outside the supported range.
     *
     * @return InvalidInstant The composed exception describing the supported range.
     */
    public static function becauseMomentIsOutOfRange(): InvalidInstant
    {
        return new InvalidInstant(
            message: 'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );
    }

    public static function becauseValueCannotBeDecoded(string $value): InvalidInstant
    {
        $template = 'The value <%s> could not be decoded into a valid instant.';

        return new InvalidInstant(message: sprintf($template, $value));
    }
}
