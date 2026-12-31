<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use TinyBlocks\Mapper\ConfigurableScalar;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\JsonBehavior;
use TinyBlocks\Mapper\ScalarCodec;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Exceptions\InvalidLocalDate;
use TinyBlocks\Time\Exceptions\InvalidSeconds;
use TinyBlocks\Time\Internal\HttpDate;
use TinyBlocks\Time\Internal\IsoMoment;
use TinyBlocks\Time\Internal\OppositeCount;
use TinyBlocks\Time\Internal\TextDecoder;
use TinyBlocks\Time\Internal\ZonedMoment;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Represents a single point on the timeline, always normalized to UTC with microsecond precision.
 *
 * <p>Two instances of this type for the same moment are always equal by value. The state is the
 * canonical UTC text at microsecond precision rather than a date-time object, because structural
 * equality compares a property that is not itself a value object by identity: an instance holding a
 * date-time object would never equal another holding the same moment, and neither would any value
 * object that wraps one. The canonical text also has a fixed width from the year 0000 on, so ordering two
 * instants compares the texts and parses neither.</p>
 *
 * <p>The latest supported moment is 9999-12-31T23:59:59.999999+00:00, because a later year does not fit the
 * four digits of the canonical text. The earliest is the lowest Unix timestamp an integer holds. An operation
 * that would leave this range throws. An instant before the year 0000 is written with a signed year, a text that
 * {@see Instant::fromString()} does not read.</p>
 *
 * <p>The mapper writes the text of {@see Instant::toIso8601()} in seconds, or in microseconds under
 * {@see Configuration::preservingMicroseconds()}. Both texts are read back.</p>
 */
#[ScalarCodec(decode: 'fromString', encode: 'toIso8601')]
final readonly class Instant implements ValueObject, JsonSerializable, ConfigurableScalar
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const int MICROSECONDS_PER_SECOND = 1_000_000;

    private function __construct(private string $canonical)
    {
    }

    /**
     * Creates an Instant representing the current moment in UTC with microsecond precision.
     *
     * @return Instant The current Instant, normalized to UTC.
     */
    public static function now(): Instant
    {
        return new Instant(canonical: IsoMoment::current());
    }

    /**
     * Creates an Instant from a date-time string.
     *
     * <p>Two formats are read: the RFC 3339 format with an explicit offset, <code>Z</code> or from
     * <code>-23:59</code> to <code>+23:59</code>, and the database format, with a space between the date and the
     * time. A database text without an offset is read in UTC, and its offset may be the hour alone, such as
     * <code>+00</code>. Without an offset, its month, day, and hour may have one digit, such as
     * <code>2026-2-7 8:27:21</code>, and any number of spaces and tabs may separate the date from the time. A
     * fraction of a second may have any number of digits. The ones after the sixth are discarded, never
     * rounded.</p>
     *
     * @param string $value A date-time string in a supported format (e.g. 2026-02-17T10:30:00+00:00).
     * @return Instant The created Instant, normalized to UTC.
     * @throws InvalidInstant If the value cannot be decoded, or if it denotes a moment after the year 9999 in UTC.
     */
    public static function fromString(string $value): Instant
    {
        return (Instant::tryFromString(value: $value) ?? throw TextDecoder::refusalOf(value: $value));
    }

    /**
     * Creates an Instant from a native date-time.
     *
     * <p>The inverse of {@see Instant::toDateTimeImmutable()}. The moment and its microseconds are kept, whatever
     * the timezone of the date-time.</p>
     *
     * @param DateTimeInterface $dateTime The date-time to read. It is not changed.
     * @return Instant The created Instant, normalized to UTC.
     * @throws InvalidInstant If the moment falls after the year 9999.
     */
    public static function fromDateTime(DateTimeInterface $dateTime): Instant
    {
        return new Instant(canonical: IsoMoment::canonicalize(dateTime: $dateTime));
    }

    /**
     * Creates an Instant from a date-time string, or returns null when the string is refused.
     *
     * <p>Reads exactly what {@see Instant::fromString()} reads. Use it when a text that is not a date-time is an
     * expected answer.</p>
     *
     * @param string $value A date-time string in a supported format (e.g. 2026-02-17T10:30:00+00:00).
     * @return Instant|null The created Instant, or null where {@see Instant::fromString()} throws.
     */
    public static function tryFromString(string $value): ?Instant
    {
        $canonical = TextDecoder::decode(value: $value);

        return !is_null($canonical) && IsoMoment::covers(canonical: $canonical)
            ? new Instant(canonical: $canonical)
            : null;
    }

    /**
     * Creates an Instant from a Unix timestamp in seconds.
     *
     * @param int $seconds The number of seconds since the Unix epoch (1970-01-01T00:00:00Z).
     * @return Instant The created Instant, normalized to UTC.
     * @throws InvalidInstant If the moment falls after the year 9999.
     */
    public static function fromUnixSeconds(int $seconds): Instant
    {
        return new Instant(canonical: IsoMoment::fromSeconds(seconds: $seconds));
    }

    /**
     * Creates an Instant from an HTTP date, or returns null when the text is not one.
     *
     * <p>Reads the three forms of RFC 9110: IMF-fixdate, RFC 850, and asctime. RFC 850 writes the year with two
     * digits, read as the year with those digits from 49 years before the current one to 50 years after it.</p>
     *
     * @param Instant $now The current moment, used only to read a year with two digits.
     * @param string $value The HTTP date (e.g. Tue, 17 Feb 2026 10:30:00 GMT).
     * @return Instant|null The created instance, or null when the text is not an HTTP date.
     */
    public static function tryFromHttpDate(Instant $now, string $value): ?Instant
    {
        $httpDate = HttpDate::tryFrom(value: $value);

        return is_null($httpDate) ? null : Instant::tryFromString(value: $httpDate->toIso8601(now: $now));
    }

    /**
     * Returns a new Instant shifted forward by the given Duration.
     *
     * @param Duration $duration The amount of time to add.
     * @return Instant A new Instant shifted forward in time.
     * @throws InvalidInstant If the resulting moment falls after the year 9999.
     */
    public function plus(Duration $duration): Instant
    {
        return new Instant(
            canonical: IsoMoment::shift(seconds: $duration->toSeconds(), canonical: $this->canonical)
        );
    }

    /**
     * Returns a new Instant shifted backward by the given Duration.
     *
     * @param Duration $duration The amount of time to subtract.
     * @return Instant A new Instant shifted backward in time.
     * @throws InvalidInstant If the resulting moment precedes the earliest Unix timestamp an integer holds.
     */
    public function minus(Duration $duration): Instant
    {
        return new Instant(
            canonical: IsoMoment::shift(seconds: -$duration->toSeconds(), canonical: $this->canonical)
        );
    }

    /**
     * Returns the Instant as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * <p>The text has second precision and is the one the mapper writes by default, so a fraction of a second is
     * not part of it. To send the fraction, encode {@see Instant::toIso8601()} with {@see Precision::Microseconds}.</p>
     *
     * @return string The text of {@see Instant::toIso8601()} in seconds, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->toIso8601());
    }

    /**
     * Tells whether this instant is strictly after the other.
     *
     * @param Instant $other The instant to compare against.
     * @return bool True if this instant follows the other.
     */
    public function isAfter(Instant $other): bool
    {
        return IsoMoment::compare(left: $this->canonical, right: $other->canonical) > 0;
    }

    /**
     * Tells whether this instant is strictly before the other.
     *
     * @param Instant $other The instant to compare against.
     * @return bool True if this instant precedes the other.
     */
    public function isBefore(Instant $other): bool
    {
        return IsoMoment::compare(left: $this->canonical, right: $other->canonical) < 0;
    }

    public function toScalar(Configuration $configuration): string
    {
        return $configuration->preservesMicroseconds()
            ? $this->toIso8601(precision: Precision::Microseconds)
            : $this->toIso8601();
    }

    /**
     * Compares this instant with another, for sorting.
     *
     * @param Instant $other The instant to compare against.
     * @return int A negative number, zero, or a positive number when this instant is before, the same moment as,
     *             or after the other.
     */
    public function compareTo(Instant $other): int
    {
        return IsoMoment::compare(left: $this->canonical, right: $other->canonical);
    }

    /**
     * Returns a new Instant with the given number of years added, re-anchored in a timezone.
     *
     * <p>A negative count shifts backward. The instant is projected into <code>$zone</code> (UTC
     * when omitted), the year shift runs on the local date through {@see LocalDate::plusYears()}
     * with the same February 29 clamping, and the result is normalized back to UTC.</p>
     *
     * <p>When the resulting local wall time happens twice in the zone because of a fall-back overlap, the
     * occurrence that keeps the offset this instant has in the zone is returned, or the earlier of the two
     * when neither has that offset, exactly as in {@see Instant::plusMonths()}. A shift of zero years
     * therefore returns the same moment.</p>
     *
     * @param int $years The number of years to add (may be negative).
     * @param Timezone|null $zone The timezone used to re-anchor the shift. Defaults to UTC.
     * @return Instant A new Instant re-anchored after the year shift, normalized to UTC.
     * @throws InvalidInstant If the resulting local date fits but its moment falls after the year 9999 in UTC.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function plusYears(int $years, ?Timezone $zone = null): Instant
    {
        $timezone = ($zone ?? Timezone::utc());
        $moment = ZonedMoment::from(zone: $timezone->toDateTimeZone(), canonical: $this->canonical);

        return new Instant(canonical: $moment->movedTo(date: $moment->date()->plusYears(years: $years)));
    }

    /**
     * Returns the Instant as an ISO 8601 string at the chosen sub-second precision, in UTC by default.
     *
     * <p>The output carries the offset of the timezone, which is +00:00 in UTC. It is composed of a date, a time,
     * and an optional fractional-seconds component determined by the precision argument:</p>
     *
     * <ul>
     * <li>Precision::Seconds (default): no fractional component, e.g. 2026-02-17T10:30:00+00:00.</li>
     * <li>Precision::Milliseconds: three fractional digits, e.g. 2026-02-17T08:27:21.106+00:00.</li>
     * <li>Precision::Microseconds: six fractional digits, e.g. 2026-02-17T08:27:21.106011+00:00.</li>
     * </ul>
     *
     * <p>Use Microseconds when interoperating with stores that hold sub-second precision (e.g. a
     * TIMESTAMP(6) column). Use Seconds for human-facing logs or APIs that do not carry sub-second
     * timing. Use Milliseconds when consumers expect millisecond resolution but not microseconds
     * (some web APIs, JavaScript Date).</p>
     *
     * @param Precision $precision The sub-second granularity to include in the output.
     *                             Defaults to Precision::Seconds.
     * @param Timezone|null $zone The timezone whose wall clock and offset are written. Defaults to UTC.
     * @return string The ISO 8601 representation at the requested precision.
     */
    public function toIso8601(Precision $precision = Precision::Seconds, ?Timezone $zone = null): string
    {
        $text = is_null($zone)
            ? $this->canonical
            : IsoMoment::zoned(zone: $zone->toDateTimeZone(), canonical: $this->canonical);

        return match ($precision) {
            Precision::Seconds      => substr_replace($text, '', -13, 7),
            Precision::Microseconds => $text,
            Precision::Milliseconds => substr_replace($text, '', -9, 3)
        };
    }

    /**
     * Returns a new Instant with the given number of years subtracted, re-anchored in a timezone.
     *
     * <p>A negative count shifts forward. Delegates to {@see Instant::plusYears()} with the sign
     * inverted, so February 29 shifted onto a common year is clamped to February 28 and the same
     * re-anchoring applies. A local wall time that happens twice keeps the offset this instant has in
     * the zone, or resolves to the earlier of the two when neither has that offset.</p>
     *
     * @param int $years The number of years to subtract (may be negative).
     * @param Timezone|null $zone The timezone used to re-anchor the shift. Defaults to UTC.
     * @return Instant A new Instant re-anchored after the year shift, normalized to UTC.
     * @throws InvalidInstant If the resulting local date fits but its moment falls after the year 9999 in UTC.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function minusYears(int $years, ?Timezone $zone = null): Instant
    {
        return $this->plusYears(years: OppositeCount::of(count: $years), zone: $zone);
    }

    /**
     * Returns a new Instant with the given number of months added, re-anchored in a timezone.
     *
     * <p>A negative count shifts backward. The instant is projected into <code>$zone</code> (UTC
     * when omitted). The calendar shift runs on the local date through {@see LocalDate::plusMonths()},
     * which clamps the day to the last valid day of the target month. The original local time of
     * day, including microseconds, is preserved, and the result is normalized back to UTC.</p>
     *
     * <p>When the resulting local wall time does not exist in the zone because of a spring-forward
     * gap, the time moves forward by the length of the gap, as in {@see LocalDate::atTime()}. For example, an
     * instant whose local time is 2026-02-08 02:30 in America/New_York, plus 1 month, targets the
     * non-existent local 2026-03-08 02:30 and resolves to 2026-03-08 03:30 -04:00, which is the
     * instant 2026-03-08T07:30:00+00:00.</p>
     *
     * <p>When the resulting local wall time happens twice in the zone because of a fall-back overlap, the
     * occurrence that keeps the offset this instant has in the zone is returned, or the earlier of the two
     * when neither has that offset, the one {@see LocalDate::atTime()} returns. For example, 01:33 happens
     * twice on 2027-11-07 in America/New_York. An instant in December, on -05:00, shifted onto it gives the
     * later occurrence, and an instant in October, on -04:00, gives the earlier. A shift of zero months
     * therefore returns the same moment.</p>
     *
     * @param int $months The number of months to add (may be negative).
     * @param Timezone|null $zone The timezone used to re-anchor the shift. Defaults to UTC.
     * @return Instant A new Instant re-anchored after the month shift, normalized to UTC.
     * @throws InvalidInstant If the resulting local date fits but its moment falls after the year 9999 in UTC.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function plusMonths(int $months, ?Timezone $zone = null): Instant
    {
        $timezone = ($zone ?? Timezone::utc());
        $moment = ZonedMoment::from(zone: $timezone->toDateTimeZone(), canonical: $this->canonical);

        return new Instant(canonical: $moment->movedTo(date: $moment->date()->plusMonths(months: $months)));
    }

    /**
     * Returns the Instant as an HTTP date, in the IMF-fixdate form of RFC 9110.
     *
     * <p>The fraction of the second is dropped.</p>
     *
     * @return string The date in GMT (e.g. Tue, 17 Feb 2026 10:30:00 GMT).
     */
    public function toHttpDate(): string
    {
        return $this->toDateTimeImmutable()->format(HttpDate::FORMAT);
    }

    /**
     * Returns a new Instant with the given number of months subtracted, re-anchored in a timezone.
     *
     * <p>A negative count shifts forward. Delegates to {@see Instant::plusMonths()} with the sign
     * inverted, so the same re-anchoring, day clamping, and spring-forward gap resolution apply. A local
     * wall time that happens twice keeps the offset this instant has in the zone, or resolves to the earlier
     * of the two when neither has that offset.</p>
     *
     * @param int $months The number of months to subtract (may be negative).
     * @param Timezone|null $zone The timezone used to re-anchor the shift. Defaults to UTC.
     * @return Instant A new Instant re-anchored after the month shift, normalized to UTC.
     * @throws InvalidInstant If the resulting local date fits but its moment falls after the year 9999 in UTC.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function minusMonths(int $months, ?Timezone $zone = null): Instant
    {
        return $this->plusMonths(months: OppositeCount::of(count: $months), zone: $zone);
    }

    /**
     * Projects this instant into a calendar date under the given timezone.
     *
     * @param Timezone $zone The timezone used to determine the civil date.
     * @return LocalDate The local date in the given timezone at this instant.
     * @throws InvalidLocalDate If the projected date falls outside the range 0001 to 9999.
     */
    public function toLocalDate(Timezone $zone): LocalDate
    {
        return ZonedMoment::from(zone: $zone->toDateTimeZone(), canonical: $this->canonical)->date();
    }

    /**
     * Projects this instant into a time of day under the given timezone.
     *
     * <p>The result is the wall clock of that timezone, the counterpart of {@see Instant::toLocalDate()}, and
     * not the time elapsed since midnight. On a day with a daylight saving transition the two differ, and both
     * occurrences of a repeated hour project to the same time of day. Seconds are discarded.</p>
     *
     * @param Timezone $zone The timezone used to determine the wall clock.
     * @return TimeOfDay The time of day in the given timezone at this instant.
     */
    public function toTimeOfDay(Timezone $zone): TimeOfDay
    {
        return ZonedMoment::from(zone: $zone->toDateTimeZone(), canonical: $this->canonical)->timeOfDay();
    }

    /**
     * Returns the Duration between this instant and another.
     *
     * <p>The result is always non-negative (absolute distance). It counts the whole seconds that separate the
     * two instants at microsecond precision, so an unfinished second is discarded.</p>
     *
     * @param Instant $other The instant to measure the distance to.
     * @return Duration The absolute duration between the two instants.
     * @throws InvalidSeconds If the distance exceeds the highest number of seconds an integer holds.
     */
    public function durationUntil(Instant $other): Duration
    {
        return Duration::fromSeconds(
            seconds: IsoMoment::secondsBetween(from: $this->canonical, to: $other->canonical)
        );
    }

    /**
     * Returns the number of seconds since the Unix epoch.
     *
     * @return int The Unix timestamp in seconds.
     */
    public function toUnixSeconds(): int
    {
        return IsoMoment::secondsOf(canonical: $this->canonical);
    }

    /**
     * Tells whether this instant is after or at the same moment as the other.
     *
     * @param Instant $other The instant to compare against.
     * @return bool True if this instant is at or after the other.
     */
    public function isAfterOrEqual(Instant $other): bool
    {
        return IsoMoment::compare(left: $this->canonical, right: $other->canonical) >= 0;
    }

    /**
     * Returns the Instant as a database text, in UTC and with microseconds.
     *
     * <p>The text has no offset, as a column without a timezone needs, such as <code>DATETIME(6)</code>. A column
     * that has a timezone, such as <code>TIMESTAMPTZ</code>, would read it in the timezone of the session and could
     * store another moment without an error. For such a column, write {@see Instant::toIso8601()} with
     * {@see Precision::Microseconds}, which carries the offset.</p>
     *
     * @return string The text in UTC, e.g. 2026-02-17 08:27:21.106011, which {@see Instant::fromString()} reads back.
     */
    public function toDatabaseText(): string
    {
        return substr_replace(substr($this->canonical, 0, -6), ' ', -16, 1);
    }

    /**
     * Tells whether this instant is before or at the same moment as the other.
     *
     * @param Instant $other The instant to compare against.
     * @return bool True if this instant is at or before the other.
     */
    public function isBeforeOrEqual(Instant $other): bool
    {
        return IsoMoment::compare(left: $this->canonical, right: $other->canonical) <= 0;
    }

    /**
     * Returns the number of microseconds since the Unix epoch.
     *
     * @return int The microseconds, negative before 1970.
     */
    public function toUnixMicroseconds(): int
    {
        return (($this->toUnixSeconds() * self::MICROSECONDS_PER_SECOND)
            + $this->toDateTimeImmutable()->getMicrosecond());
    }

    /**
     * Returns the Instant as a DateTimeImmutable in UTC.
     *
     * @return DateTimeImmutable The UTC date-time with microsecond precision.
     */
    public function toDateTimeImmutable(): DateTimeImmutable
    {
        return IsoMoment::restore(canonical: $this->canonical);
    }
}
