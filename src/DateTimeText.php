<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateTimeImmutable;
use TinyBlocks\Time\Internal\Decoders\WrittenMoment;

/**
 * Date and time received as text, such as a filter of a request, that keeps the fraction digits it was written with.
 *
 * <p>More lenient than {@see Instant::fromString()}: the time and the offset are optional, and the fraction has up to
 * nine digits. Without a time it is midnight, and without an offset it is in UTC.</p>
 */
final readonly class DateTimeText
{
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
        $written = WrittenMoment::tryFrom(value: $value);

        return is_null($written) ? null : new DateTimeText(moment: $written->moment, fraction: $written->fraction);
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
