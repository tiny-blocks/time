<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateTimeImmutable;

/**
 * Date and time received as text, such as a filter of a request, that keeps the fraction digits it was written with.
 *
 * <p>More lenient than {@see Instant::fromString()}: the time and the offset are optional, and the fraction has up to
 * nine digits. Without a time it is midnight, and without an offset it is in UTC.</p>
 */
final readonly class DateTimeText
{
    private const string PATTERN = '/^(?<year>\d{4})-(?<month>\d{2})-(?<day>\d{2})'
        . '(?:[T ](?:[01]\d|2[0-3])(?::[0-5]\d){2}(?<fraction>\.\d{1,9})?'
        . '(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))?)?$/D';
    private const string LATEST_YEAR = '9999';
    private const string EARLIEST_YEAR = '0001';
    private const string DATABASE_FORMAT = 'Y-m-d H:i:s';

    private function __construct(private DateTimeImmutable $moment, private string $fraction)
    {
    }

    /**
     * Creates a DateTimeText from a text, or returns null when it is not one.
     *
     * @param string $value The ISO 8601 text, with a <code>T</code> or a space between the date and the time.
     * @return DateTimeText|null The created instance, or null when the text has another form, does not exist in the
     *                           calendar, or is outside the years 1 to 9999 in UTC.
     */
    public static function tryFrom(string $value): ?DateTimeText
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
            ? new DateTimeText(moment: $moment, fraction: ($parts['fraction'] ?? ''))
            : null;
    }

    /**
     * Returns the DateTimeText as UTC text for a database, with the fraction digits it was written with.
     *
     * @return string The text, such as <code>2026-02-17 10:30:00.5</code>.
     */
    public function toDatabaseText(): string
    {
        $template = '%s%s';

        return sprintf($template, $this->moment->format(self::DATABASE_FORMAT), $this->fraction);
    }
}
