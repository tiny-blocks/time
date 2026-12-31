<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use JsonSerializable;
use TinyBlocks\Mapper\JsonBehavior;
use TinyBlocks\Time\Exceptions\InvalidSeconds;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Represents an elapsed interval measured by a {@see MonotonicClock}, expressed in nanoseconds.
 *
 * <p>Distinct from the wall-clock {@see Duration}: an Elapsed is the delta between two readings
 * on the same monotonic clock and carries no calendar meaning. Construction normally happens
 * through {@see Stopwatch}. The {@see Elapsed::fromNanoseconds} factory exists for callers that
 * already hold a precomputed delta.</p>
 */
final readonly class Elapsed implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const int LONGEST_SECONDS = 9_223_372_036;
    private const int NANOSECONDS_PER_SECOND = 1_000_000_000;
    private const int NANOSECONDS_PER_MICROSECOND = 1_000;
    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    private function __construct(public int $nanoseconds)
    {
    }

    /**
     * Creates an Elapsed from a duration.
     *
     * @param Duration $duration The duration, lowered to about 292 years when it is longer than that.
     * @return Elapsed The created Elapsed instance.
     */
    public static function fromDuration(Duration $duration): Elapsed
    {
        return new Elapsed(
            nanoseconds: (min($duration->toSeconds(), self::LONGEST_SECONDS) * self::NANOSECONDS_PER_SECOND)
        );
    }

    /**
     * Creates an Elapsed from a precomputed nanosecond count.
     *
     * @param int $nanoseconds The elapsed interval expressed in nanoseconds.
     * @return Elapsed The created Elapsed instance.
     */
    public static function fromNanoseconds(int $nanoseconds): Elapsed
    {
        return new Elapsed(nanoseconds: $nanoseconds);
    }

    /**
     * Returns the Elapsed as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The number of nanoseconds.
     */
    public function toJson(): string
    {
        return (string)$this->nanoseconds;
    }

    /**
     * Returns the Elapsed as a Duration, rounded up to the next whole second.
     *
     * @return Duration The duration, never shorter than the interval.
     * @throws InvalidSeconds If the interval is of minus one second or less.
     */
    public function toDuration(): Duration
    {
        return Duration::fromSeconds(seconds: (int)ceil($this->nanoseconds / self::NANOSECONDS_PER_SECOND));
    }

    /**
     * Returns the Elapsed as a whole number of microseconds, without the remaining nanoseconds.
     *
     * @return int The elapsed interval in microseconds.
     */
    public function toMicroseconds(): int
    {
        return intdiv($this->nanoseconds, self::NANOSECONDS_PER_MICROSECOND);
    }

    /**
     * Returns the Elapsed as a millisecond count rounded to two decimal places.
     *
     * @return float The elapsed interval in milliseconds.
     */
    public function toMilliseconds(): float
    {
        return round(($this->nanoseconds / self::NANOSECONDS_PER_MILLISECOND), 2);
    }
}
