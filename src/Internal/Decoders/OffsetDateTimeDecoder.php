<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal\Decoders;

use DateTimeImmutable;

final readonly class OffsetDateTimeDecoder implements Decoder
{
    private const string FORMAT = 'Y-m-d\TH:i:s.uP';
    private const string PATTERN = '/^(?P<civil>\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2})(?:\.(?P<fraction>\d{1,6})\d*)?'
        . '(?:Z|(?P<offset>[+\-](?:[01]\d|2[0-3]):[0-5]\d))$/D';
    private const string UTC_OFFSET = '+00:00';
    private const int FRACTION_DIGITS = 6;

    public function decode(string $value): ?DateTimeImmutable
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            return null;
        }

        $offset = ($matches['offset'] ?? self::UTC_OFFSET);
        $template = '%s.%s%s';
        $fraction = str_pad(($matches['fraction'] ?? ''), self::FRACTION_DIGITS, '0');
        $normalized = sprintf($template, $matches['civil'], $fraction, $offset);
        $parsed = DateTimeImmutable::createFromFormat(self::FORMAT, $normalized);

        return $parsed === false || DateTimeImmutable::getLastErrors() !== false ? null : $parsed;
    }
}
