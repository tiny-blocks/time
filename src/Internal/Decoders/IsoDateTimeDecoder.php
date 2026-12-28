<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal\Decoders;

use TinyBlocks\Time\Internal\CivilSeconds;
use TinyBlocks\Time\Internal\IsoMoment;

final class IsoDateTimeDecoder
{
    private const string PATTERN = '/^\d{4}-\d{2}-\d{2}(?:(?P<iso>[Tt])| )'
        . '(?P<time>(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6}+)?)(?:(?<=\.\d{6})\d++)?'
        . '(?(iso)(?:[Zz]|[+\-]00:00|(?P<offset>[+\-](?:[01]\d|2[0-3]):[0-5]\d))'
        . '|(?: ?(?:[Zz]|[+\-]00(?::00)?|(?P<offset>[+\-](?:[01]\d|2[0-3])(?::[0-5]\d)?)))?)$/DJ';
    private const int DATE_LENGTH = 10;
    private const int TIME_POSITION = 11;
    private const int YEARS_PER_CYCLE = 400;
    private const int SECONDS_PER_HOUR = 3600;
    private const int SECONDS_PER_MINUTE = 60;

    private function __construct()
    {
    }

    public static function decode(string $value): ?string
    {
        $isRead = preg_match(self::PATTERN, $value, $matches) === 1
            && checkdate((int)substr($value, 5), (int)substr($value, 8), ((int)$value + self::YEARS_PER_CYCLE));

        if (!$isRead) {
            return null;
        }

        $time = $matches['time'];
        $offset = ($matches['offset'] ?? null);
        $midnight = substr_replace(IsoMoment::EPOCH, substr($value, 0, self::DATE_LENGTH), 0, self::DATE_LENGTH);
        $canonical = substr_replace($midnight, $time, self::TIME_POSITION, strlen($time));

        if (is_null($offset)) {
            return $canonical;
        }

        $seconds = CivilSeconds::of(canonical: $canonical);
        $distance = (((int)substr($offset, 1) * self::SECONDS_PER_HOUR)
            + ((int)substr($offset, 4) * self::SECONDS_PER_MINUTE));

        return IsoMoment::written(
            seconds: str_starts_with($offset, '-') ? ($seconds + $distance) : ($seconds - $distance),
            canonical: $canonical
        );
    }
}
