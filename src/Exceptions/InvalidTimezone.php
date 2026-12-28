<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a string is not a recognized IANA timezone identifier.
 */
final class InvalidTimezone extends InvalidArgumentException
{
    /**
     * Creates an InvalidTimezone signaling a text that is not an IANA timezone identifier.
     *
     * @param string $identifier The refused text. Its control and non-ASCII bytes are escaped in the message.
     * @return InvalidTimezone The composed exception describing the refused text.
     */
    public static function becauseIdentifierIsInvalid(string $identifier): InvalidTimezone
    {
        $template = 'Timezone <%s> is invalid.';

        return new InvalidTimezone(message: sprintf($template, addcslashes($identifier, "\0..\37\177..\377")));
    }
}
