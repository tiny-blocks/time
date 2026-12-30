<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use JsonSerializable;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Time\Exceptions\InvalidTimeOfDay;
use TinyBlocks\Time\Internal\JsonBehavior;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Represents a time of day (hour and minute) without date or timezone context.
 * Values range from 00:00 to 23:59.
 */
#[Factory(method: 'from')]
final readonly class TimeOfDay implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const string PATTERN = '/^(?P<hour>\d{2}):(?P<minute>\d{2})(?::[0-5]\d(?:\.\d++)?)?$/D';

    private const int MAX_HOUR = 23;
    private const int MAX_MINUTE = 59;
    private const int MINUTES_PER_HOUR = 60;

    private function __construct(public int $hour, public int $minute)
    {
    }

    /**
     * Creates a TimeOfDay from hour and minute components.
     *
     * @param int $hour The hour (0-23).
     * @param int $minute The minute (0-59).
     * @return TimeOfDay The created time of day.
     * @throws InvalidTimeOfDay If hour or minute is out of range.
     */
    public static function from(int $hour, int $minute): TimeOfDay
    {
        if ($hour < 0 || $hour > self::MAX_HOUR) {
            throw InvalidTimeOfDay::becauseHourIsOutOfRange(hour: $hour);
        }

        if ($minute < 0 || $minute > self::MAX_MINUTE) {
            throw InvalidTimeOfDay::becauseMinuteIsOutOfRange(minute: $minute);
        }

        return new TimeOfDay(hour: $hour, minute: $minute);
    }

    /**
     * Creates a TimeOfDay representing noon (12:00).
     *
     * @return TimeOfDay Noon.
     */
    public static function noon(): TimeOfDay
    {
        return new TimeOfDay(hour: 12, minute: 0);
    }

    /**
     * Creates a TimeOfDay representing midnight (00:00).
     *
     * @return TimeOfDay Midnight.
     */
    public static function midnight(): TimeOfDay
    {
        return new TimeOfDay(hour: 0, minute: 0);
    }

    /**
     * Creates a TimeOfDay from a string in "HH:MM" or "HH:MM:SS" format.
     * The seconds may have a fraction with any number of digits. When seconds are present, they are discarded.
     *
     * @param string $value The time string (e.g. "08:30", "08:30:00", "08:30:00.000").
     * @return TimeOfDay The created time of day.
     * @throws InvalidTimeOfDay If the format is invalid or values are out of range.
     */
    public static function fromString(string $value): TimeOfDay
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            throw InvalidTimeOfDay::becauseFormatIsInvalid(value: $value);
        }

        return TimeOfDay::from(hour: (int)$matches['hour'], minute: (int)$matches['minute']);
    }

    /**
     * Creates a TimeOfDay from an Instant, always read in UTC.
     *
     * <p>Use {@see Instant::toTimeOfDay()} for the wall clock of another timezone.</p>
     *
     * @param Instant $instant The point in time to extract the time from (in UTC).
     * @return TimeOfDay The corresponding time of day in UTC.
     */
    public static function fromInstant(Instant $instant): TimeOfDay
    {
        return $instant->toTimeOfDay(zone: Timezone::utc());
    }

    /**
     * Creates a TimeOfDay from a time string, or returns null when the string is refused.
     *
     * <p>Reads exactly what {@see TimeOfDay::fromString()} reads. Use it when a text that is not a time of day is
     * an expected answer.</p>
     *
     * @param string $value The time string (e.g. "08:30", "08:30:00", "08:30:00.000").
     * @return TimeOfDay|null The created time of day, or null where {@see TimeOfDay::fromString()} throws.
     */
    public static function tryFromString(string $value): ?TimeOfDay
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            return null;
        }

        $hour = (int)$matches['hour'];
        $minute = (int)$matches['minute'];

        return $hour <= self::MAX_HOUR && $minute <= self::MAX_MINUTE
            ? new TimeOfDay(hour: $hour, minute: $minute)
            : null;
    }

    /**
     * Returns the TimeOfDay as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The numbers under the keys <code>hour</code> and <code>minute</code>.
     */
    public function toJson(): string
    {
        $template = '{"hour":%d,"minute":%d}';

        return sprintf($template, $this->hour, $this->minute);
    }

    /**
     * Tells whether this time is strictly after another.
     *
     * @param TimeOfDay $other The time to compare against.
     * @return bool True if this time follows the other.
     */
    public function isAfter(TimeOfDay $other): bool
    {
        return $this->toMinutesSinceMidnight() > $other->toMinutesSinceMidnight();
    }

    /**
     * Tells whether this time is strictly before another.
     *
     * @param TimeOfDay $other The time to compare against.
     * @return bool True if this time precedes the other.
     */
    public function isBefore(TimeOfDay $other): bool
    {
        return $this->toMinutesSinceMidnight() < $other->toMinutesSinceMidnight();
    }

    /**
     * Returns the TimeOfDay as a string.
     *
     * @return string The time formatted as "HH:MM".
     */
    public function toString(): string
    {
        $template = '%02d:%02d';

        return sprintf($template, $this->hour, $this->minute);
    }

    /**
     * Compares this time with another, for sorting.
     *
     * @param TimeOfDay $other The time to compare against.
     * @return int A negative number, zero, or a positive number when this time is before, equal to,
     *             or after the other.
     */
    public function compareTo(TimeOfDay $other): int
    {
        return ($this->toMinutesSinceMidnight() <=> $other->toMinutesSinceMidnight());
    }

    /**
     * Returns the TimeOfDay as a Duration since midnight.
     *
     * @return Duration The duration since midnight.
     */
    public function toDuration(): Duration
    {
        return Duration::fromMinutes(minutes: $this->toMinutesSinceMidnight());
    }

    /**
     * Returns the Duration between this time and another.
     * The other time must be after this time.
     *
     * @param TimeOfDay $other The later time of day.
     * @return Duration The duration between the two times.
     * @throws InvalidTimeOfDay If the other time is not after this time.
     */
    public function durationUntil(TimeOfDay $other): Duration
    {
        $difference = ($other->toMinutesSinceMidnight() - $this->toMinutesSinceMidnight());

        if ($difference <= 0) {
            throw InvalidTimeOfDay::becauseEndIsNotAfterStart(from: $this, to: $other);
        }

        return Duration::fromMinutes(minutes: $difference);
    }

    /**
     * Tells whether this time is after or equal to another.
     *
     * @param TimeOfDay $other The time to compare against.
     * @return bool True if this time is at or after the other.
     */
    public function isAfterOrEqual(TimeOfDay $other): bool
    {
        return $this->toMinutesSinceMidnight() >= $other->toMinutesSinceMidnight();
    }

    /**
     * Tells whether this time is before or equal to another.
     *
     * @param TimeOfDay $other The time to compare against.
     * @return bool True if this time is at or before the other.
     */
    public function isBeforeOrEqual(TimeOfDay $other): bool
    {
        return $this->toMinutesSinceMidnight() <= $other->toMinutesSinceMidnight();
    }

    /**
     * Returns the total number of minutes since midnight.
     *
     * @return int Minutes since 00:00.
     */
    public function toMinutesSinceMidnight(): int
    {
        return (($this->hour * self::MINUTES_PER_HOUR) + $this->minute);
    }
}
