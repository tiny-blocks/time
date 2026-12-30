<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateTimeImmutable;
use JsonSerializable;
use TinyBlocks\Mapper\ScalarCodec;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Exceptions\InvalidLocalDate;
use TinyBlocks\Time\Internal\CalendarDay;
use TinyBlocks\Time\Internal\CivilMoment;
use TinyBlocks\Time\Internal\CivilSeconds;
use TinyBlocks\Time\Internal\IsoDate;
use TinyBlocks\Time\Internal\JsonBehavior;
use TinyBlocks\Time\Internal\OppositeCount;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Represents a calendar date (year, month, day) without time and without timezone.
 *
 * <p>Two instances of this type for the same date are always equal by value, and their ordering
 * depends on the date alone. The state is the canonical text rather than a date-time object for
 * both reasons: structural equality compares a property that is not itself a value object by
 * identity, and a date-time object parsed from a date carries the wall clock of the moment it was
 * parsed, which made two instances of the same date order as if one preceded the other. The text has a fixed
 * width, so ordering two dates compares the texts and parses neither.</p>
 */
#[ScalarCodec(decode: 'fromString', encode: 'toIso8601')]
final readonly class LocalDate implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const int MAX_YEAR = 9999;
    private const int MIN_YEAR = 1;
    private const string DATE_FORMAT = 'Y-m-d';
    private const string DATE_PATTERN = '/^(?P<year>\d{4})-(?P<month>\d{2})-(?P<day>\d{2})$/D';
    private const int SECONDS_PER_MINUTE = 60;

    private function __construct(private string $canonical)
    {
    }

    /**
     * Creates a LocalDate from explicit year, month, and day components.
     *
     * @param int $year The calendar year (1-9999).
     * @param int $month The month of the year (1-12).
     * @param int $day The day of the month (1-31, validated per month and leap year).
     * @return LocalDate The created local date.
     * @throws InvalidLocalDate If the combination does not form a valid calendar date.
     */
    public static function of(int $year, int $month, int $day): LocalDate
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR || !checkdate($month, $day, $year)) {
            throw InvalidLocalDate::becauseComponentsAreInvalid(year: $year, month: $month, day: $day);
        }

        $template = '%04d-%02d-%02d';

        return new LocalDate(canonical: sprintf($template, $year, $month, $day));
    }

    /**
     * Creates a LocalDate representing today in the given timezone.
     *
     * @param Timezone $zone The timezone used to determine the current civil date.
     * @return LocalDate Today's local date in the given timezone.
     */
    public static function today(Timezone $zone): LocalDate
    {
        $dateTime = new DateTimeImmutable(timezone: $zone->toDateTimeZone());

        return LocalDate::fromString(value: $dateTime->format(self::DATE_FORMAT));
    }

    /**
     * Creates a LocalDate by parsing an ISO 8601 date string (YYYY-MM-DD).
     *
     * @param string $value A date string in YYYY-MM-DD format (e.g. "2026-05-23").
     * @return LocalDate The created local date.
     * @throws InvalidLocalDate If the string is malformed or encodes a date that does not exist or falls outside
     *                          the range 0001 to 9999.
     */
    public static function fromString(string $value): LocalDate
    {
        return (LocalDate::tryFromString(value: $value)
            ?? throw InvalidLocalDate::becauseValueIsInvalid(value: $value));
    }

    /**
     * Creates a LocalDate from an ISO 8601 date string, or returns null when the string is refused.
     *
     * <p>Reads exactly what {@see LocalDate::fromString()} reads. Use it when a text that is not a date is an
     * expected answer.</p>
     *
     * @param string $value A date string in YYYY-MM-DD format (e.g. "2026-05-23").
     * @return LocalDate|null The created local date, or null where {@see LocalDate::fromString()} throws.
     */
    public static function tryFromString(string $value): ?LocalDate
    {
        $isCalendarDate = preg_match(self::DATE_PATTERN, $value, $matches) === 1
            && checkdate((int)$matches['month'], (int)$matches['day'], (int)$matches['year']);

        return $isCalendarDate ? new LocalDate(canonical: $value) : null;
    }

    /**
     * Returns the year.
     *
     * @return int The four-digit calendar year.
     */
    public function year(): int
    {
        return (int)$this->canonical;
    }

    /**
     * Returns the month of the year.
     *
     * @return int The month (1-12).
     */
    public function month(): int
    {
        return (int)substr($this->canonical, 5);
    }

    /**
     * Combines this date with a time of day, read in the given timezone, into an Instant.
     *
     * <p>This is the inverse of {@see Instant::toLocalDate()}. The date and the time are civil values,
     * so the timezone is what anchors them to a point on the timeline.</p>
     *
     * <p>Daylight saving leaves two civil times that are not one-to-one with the timeline, and both
     * resolve deterministically. A time inside the spring-forward gap does not exist, and it moves
     * forward by the length of the gap, so 02:30 in a one-hour gap maps to the same instant as 03:30. A
     * time inside the fall-back overlap happens twice, and it maps to the earlier of the two, the one still
     * on the pre-transition offset.</p>
     *
     * @param TimeOfDay $time The civil time of day to combine with this date.
     * @param Timezone $zone The timezone the civil date and time are read in.
     * @return Instant The instant those civil values denote in that timezone.
     * @throws InvalidInstant If the moment falls after the year 9999 in UTC.
     */
    public function atTime(TimeOfDay $time, Timezone $zone): Instant
    {
        $midnight = CivilSeconds::of(canonical: $this->canonical);
        $civilSeconds = ($midnight + ($time->toMinutesSinceMidnight() * self::SECONDS_PER_MINUTE));
        $moment = CivilMoment::from(zone: $zone->toDateTimeZone(), civilSeconds: $civilSeconds);

        return Instant::fromUnixSeconds(seconds: $moment->toEarliestUnixSeconds());
    }

    /**
     * Returns the LocalDate as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The text of {@see LocalDate::toIso8601()}, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->toIso8601());
    }

    /**
     * Tells whether this date is strictly after another.
     *
     * @param LocalDate $other The date to compare against.
     * @return bool True if this date follows the other.
     */
    public function isAfter(LocalDate $other): bool
    {
        return $this->canonical > $other->canonical;
    }

    /**
     * Tells whether this date is strictly before another.
     *
     * @param LocalDate $other The date to compare against.
     * @return bool True if this date precedes the other.
     */
    public function isBefore(LocalDate $other): bool
    {
        return $this->canonical < $other->canonical;
    }

    /**
     * Returns a copy of this date shifted forward by the given number of days.
     *
     * <p>A negative count shifts backward.</p>
     *
     * @param int $days The number of days to add (may be negative).
     * @return LocalDate A new LocalDate shifted forward by the given count.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function plusDays(int $days): LocalDate
    {
        return new LocalDate(canonical: IsoDate::shift(days: $days, canonical: $this->canonical));
    }

    /**
     * Compares this date with another, for sorting.
     *
     * @param LocalDate $other The date to compare against.
     * @return int A negative number, zero, or a positive number when this date is before, equal to,
     *             or after the other.
     */
    public function compareTo(LocalDate $other): int
    {
        return ($this->canonical <=> $other->canonical);
    }

    /**
     * Returns the day of the week for this date.
     *
     * @return DayOfWeek The day of the week (Monday through Sunday).
     */
    public function dayOfWeek(): DayOfWeek
    {
        return DayOfWeek::from((int)gmdate('N', CivilSeconds::of(canonical: $this->canonical)));
    }

    /**
     * Returns the number of days from this date to another.
     *
     * <p>The count is signed, unlike {@see Instant::durationUntil()}. Shifting this date with
     * {@see LocalDate::plusDays()} by the result gives the other date.</p>
     *
     * @param LocalDate $other The date to count the days to.
     * @return int The number of days, negative when the other date is earlier than this one.
     */
    public function daysUntil(LocalDate $other): int
    {
        return IsoDate::daysBetween(from: $this->canonical, to: $other->canonical);
    }

    /**
     * Returns a copy of this date shifted backward by the given number of days.
     *
     * <p>A negative count shifts forward.</p>
     *
     * @param int $days The number of days to subtract (may be negative).
     * @return LocalDate A new LocalDate shifted backward by the given count.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function minusDays(int $days): LocalDate
    {
        return $this->plusDays(days: OppositeCount::of(count: $days));
    }

    /**
     * Returns a copy of this date shifted forward by the given number of years.
     *
     * <p>A negative count shifts backward. February 29 shifted onto a common year is clamped to
     * February 28, exactly as the month shift clamps in {@see LocalDate::plusMonths()}.</p>
     *
     * @param int $years The number of years to add (may be negative).
     * @return LocalDate A new LocalDate with the year shifted and the day clamped.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function plusYears(int $years): LocalDate
    {
        $year = $this->year();
        $lowestShift = (self::MIN_YEAR - $year);
        $highestShift = (self::MAX_YEAR - $year);

        if ($years < $lowestShift || $years > $highestShift) {
            throw InvalidLocalDate::becauseShiftIsOutOfRange();
        }

        $month = $this->month();
        $targetYear = ($year + $years);
        $clampedDay = CalendarDay::clamp(year: $targetYear, month: $month, day: $this->dayOfMonth());

        return LocalDate::of(year: $targetYear, month: $month, day: $clampedDay);
    }

    /**
     * Returns the LocalDate as an ISO 8601 date string (YYYY-MM-DD).
     *
     * @return string The date in YYYY-MM-DD format (e.g. "2026-05-23").
     */
    public function toIso8601(): string
    {
        return $this->canonical;
    }

    /**
     * Returns the day of the month.
     *
     * @return int The day (1-31).
     */
    public function dayOfMonth(): int
    {
        return (int)substr($this->canonical, 8);
    }

    /**
     * Returns a copy of this date shifted backward by the given number of years.
     *
     * <p>A negative count shifts forward. February 29 shifted onto a common year is clamped to
     * February 28, exactly as the month shift clamps in {@see LocalDate::plusMonths()}.</p>
     *
     * @param int $years The number of years to subtract (may be negative).
     * @return LocalDate A new LocalDate with the year shifted and the day clamped.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function minusYears(int $years): LocalDate
    {
        return $this->plusYears(years: OppositeCount::of(count: $years));
    }

    /**
     * Returns a copy of this date shifted forward by the given number of months.
     *
     * <p>A negative count shifts backward. The shift moves the year and month first, then clamps
     * the day to the last valid day of the target month. When the original day does not exist in a
     * shorter target month, the result lands on that month's final day.</p>
     *
     * <ul>
     * <li>2026-01-31 plus 1 month becomes 2026-02-28.</li>
     * <li>2028-01-31 plus 1 month becomes 2028-02-29.</li>
     * <li>2026-03-31 minus 1 month becomes 2026-02-28.</li>
     * </ul>
     *
     * <p>Because the day is clamped, the operation is not associative. Shifting 2026-01-31
     * forward by 1 month and then back by 1 month yields 2026-01-28, not the original day.</p>
     *
     * @param int $months The number of months to add (may be negative).
     * @return LocalDate A new LocalDate with the year and month shifted and the day clamped.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function plusMonths(int $months): LocalDate
    {
        $baseMonths = (($this->year() * 12) + ($this->month() - 1));
        $lowestShift = ((self::MIN_YEAR * 12) - $baseMonths);
        $highestShift = ((self::MAX_YEAR * 12) + 11 - $baseMonths);

        if ($months < $lowestShift || $months > $highestShift) {
            throw InvalidLocalDate::becauseShiftIsOutOfRange();
        }

        $totalMonths = ($baseMonths + $months);
        $targetYear = intdiv($totalMonths, 12);
        $targetMonth = (($totalMonths % 12) + 1);
        $clampedDay = CalendarDay::clamp(year: $targetYear, month: $targetMonth, day: $this->dayOfMonth());

        return LocalDate::of(year: $targetYear, month: $targetMonth, day: $clampedDay);
    }

    /**
     * Returns the moment this date begins, its midnight in the given timezone.
     *
     * <p>Midnight is resolved as {@see LocalDate::atTime()} resolves any time. Where the clocks skip midnight, the
     * day begins after the gap, at 01:00 when the gap has one hour. Where midnight happens twice, it is the earlier
     * of the two.</p>
     *
     * @param Timezone $zone The timezone the date is read in.
     * @return Instant The instant of midnight on this date in that timezone.
     * @throws InvalidInstant If the moment falls after the year 9999 in UTC.
     */
    public function startOfDay(Timezone $zone): Instant
    {
        return $this->atTime(time: TimeOfDay::midnight(), zone: $zone);
    }

    /**
     * Returns a copy of this date shifted backward by the given number of months.
     *
     * <p>A negative count shifts forward. The day is clamped to the last valid day of the target
     * month, exactly as in {@see LocalDate::plusMonths()}. Because of the clamp, the operation is
     * not associative.</p>
     *
     * @param int $months The number of months to subtract (may be negative).
     * @return LocalDate A new LocalDate with the year and month shifted and the day clamped.
     * @throws InvalidLocalDate If the resulting date falls outside the range 0001 to 9999.
     */
    public function minusMonths(int $months): LocalDate
    {
        return $this->plusMonths(months: OppositeCount::of(count: $months));
    }

    /**
     * Tells whether this date is after or equal to another.
     *
     * @param LocalDate $other The date to compare against.
     * @return bool True if this date is at or after the other.
     */
    public function isAfterOrEqual(LocalDate $other): bool
    {
        return $this->canonical >= $other->canonical;
    }

    /**
     * Tells whether this date is before or equal to another.
     *
     * @param LocalDate $other The date to compare against.
     * @return bool True if this date is at or before the other.
     */
    public function isBeforeOrEqual(LocalDate $other): bool
    {
        return $this->canonical <= $other->canonical;
    }
}
