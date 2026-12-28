<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal\Decoders;

final class UnpaddedDateTimeDecoder
{
    private const string PATTERN = '/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ \t]|\xC2\xA0|\xE2\x80\xAF)++(\d{1,2})'
        . '(:\d{2}:\d{2}(?:\.\d++)?)$/D';

    private function __construct()
    {
    }

    public static function decode(string $value): ?string
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            return null;
        }

        $template = '%s-%02d-%02d %02d%s';
        [, $year, $month, $day, $hour, $rest] = $matches;

        return IsoDateTimeDecoder::decode(value: sprintf($template, $year, $month, $day, $hour, $rest));
    }
}
