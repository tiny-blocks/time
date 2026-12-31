<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

final readonly class HttpDate
{
    public const string FORMAT = 'D, d M Y H:i:s \G\M\T';
    private const array MONTHS = [
        'Jan' => '01',
        'Feb' => '02',
        'Mar' => '03',
        'Apr' => '04',
        'May' => '05',
        'Jun' => '06',
        'Jul' => '07',
        'Aug' => '08',
        'Sep' => '09',
        'Oct' => '10',
        'Nov' => '11',
        'Dec' => '12'
    ];
    private const int CENTURY = 100;
    private const array PATTERNS = [
        '/^[A-Z][a-z]{2}, (?<day>\d\d) (?<month>[A-Z][a-z]{2}) (?<year>\d{4}) (?<time>\d\d:\d\d:\d\d) GMT$/',
        '/^[A-Z][a-z]+day, (?<day>\d\d)-(?<month>[A-Z][a-z]{2})-(?<year>\d\d) (?<time>\d\d:\d\d:\d\d) GMT$/',
        '/^[A-Z][a-z]{2} (?<month>[A-Z][a-z]{2}) (?<day>[ \d]\d) (?<time>\d\d:\d\d:\d\d) (?<year>\d{4})$/'
    ];
    private const int SHORT_YEAR = 2;
    private const int YEARS_BEHIND = 49;

    private function __construct(
        private string $day,
        private string $time,
        private int $year,
        private string $month,
        private bool $hasCentury
    ) {
    }

    public static function tryFrom(string $value): ?HttpDate
    {
        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $value, $parts) === 1) {
                return new HttpDate(
                    day: $parts['day'],
                    time: $parts['time'],
                    year: (int)$parts['year'],
                    month: (self::MONTHS[$parts['month']] ?? ''),
                    hasCentury: strlen($parts['year']) !== self::SHORT_YEAR
                );
            }
        }

        return null;
    }

    public function toIso8601(Instant $now): string
    {
        $year = $this->year;

        if (!$this->hasCentury) {
            $earliest = ($now->toLocalDate(zone: Timezone::utc())->year() - self::YEARS_BEHIND);
            $year = ($earliest + (((($year - $earliest) % self::CENTURY) + self::CENTURY) % self::CENTURY));
        }

        $template = '%04d-%s-%02dT%s+00:00';

        return sprintf($template, $year, $this->month, $this->day, $this->time);
    }
}
