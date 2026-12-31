<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value does not have the form of an ISO 3166-1 alpha-2 country code.
 */
final class InvalidCountryCode extends InvalidArgumentException
{
    /**
     * Creates an InvalidCountryCode for a value without exactly two letters.
     *
     * @param string $alpha2 The refused value.
     * @return InvalidCountryCode The created exception.
     */
    public static function becauseFormIsInvalid(string $alpha2): InvalidCountryCode
    {
        $template = 'The value <%s> is not a two-letter country code.';

        return new InvalidCountryCode(message: sprintf($template, addcslashes($alpha2, "\0..\37\177..\377")));
    }
}
