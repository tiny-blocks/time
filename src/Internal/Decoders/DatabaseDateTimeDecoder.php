<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal\Decoders;

use DateTimeImmutable;
use TinyBlocks\Time\Timezone;

final readonly class DatabaseDateTimeDecoder implements Decoder
{
    private const string FORMAT = 'Y-m-d H:i:s';
    private const string NULL_BYTE = "\0";
    private const string FORMAT_MICRO = 'Y-m-d H:i:s.u';
    private const string EXCESS_FRACTION = '/^(?P<supported>.*\.\d{6})\d+$/D';

    public function decode(string $value): ?DateTimeImmutable
    {
        if (str_contains($value, self::NULL_BYTE)) {
            return null;
        }

        $format = str_contains($value, '.') ? self::FORMAT_MICRO : self::FORMAT;
        $truncated = preg_match(self::EXCESS_FRACTION, $value, $matches) === 1 ? $matches['supported'] : $value;
        $parsed = DateTimeImmutable::createFromFormat($format, $truncated, Timezone::utc()->toDateTimeZone());

        return $parsed === false || DateTimeImmutable::getLastErrors() !== false ? null : $parsed;
    }
}
