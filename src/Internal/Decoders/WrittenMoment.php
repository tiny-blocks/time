<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal\Decoders;

use DateTimeImmutable;
use TinyBlocks\Time\Timezone;

final readonly class WrittenMoment
{
    private const string PATTERN = '/^(?<year>\d{4})-(?<month>\d{2})-(?<day>\d{2})'
        . '(?:[T ](?:[01]\d|2[0-3])(?::[0-5]\d){2}(?<fraction>\.\d{1,9})?'
        . '(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))?)?$/D';
    private const string LATEST_YEAR = '9999';
    private const string EARLIEST_YEAR = '0001';

    private function __construct(public DateTimeImmutable $moment, public string $fraction)
    {
    }

    public static function tryFrom(string $value): ?WrittenMoment
    {
        $isWellFormed = preg_match(self::PATTERN, $value, $parts) === 1
            && checkdate((int)$parts['month'], (int)$parts['day'], (int)$parts['year']);

        if (!$isWellFormed) {
            return null;
        }

        $utc = Timezone::utc()->toDateTimeZone();
        $moment = new DateTimeImmutable(datetime: $value, timezone: $utc)->setTimezone($utc);
        $year = $moment->format('Y');

        return strlen($year) === strlen(self::LATEST_YEAR) && $year >= self::EARLIEST_YEAR
            ? new WrittenMoment(moment: $moment, fraction: ($parts['fraction'] ?? ''))
            : null;
    }
}
