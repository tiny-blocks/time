<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Internal\Decoders\IsoDateTimeDecoder;
use TinyBlocks\Time\Internal\Decoders\UnpaddedDateTimeDecoder;

final class TextDecoder
{
    private function __construct()
    {
    }

    public static function decode(string $value): ?string
    {
        $canonical = IsoDateTimeDecoder::decode(value: $value);
        $canonical ??= UnpaddedDateTimeDecoder::decode(value: $value);

        return $canonical;
    }

    public static function refusalOf(string $value): InvalidInstant
    {
        return is_null(TextDecoder::decode(value: $value))
            ? InvalidInstant::becauseValueCannotBeDecoded(value: $value)
            : InvalidInstant::becauseMomentIsOutOfRange();
    }
}
