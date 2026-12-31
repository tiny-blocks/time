<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

/**
 * Moment of a monotonic clock that ends a wait, unaffected by adjustments of the system clock.
 */
final readonly class Deadline
{
    private function __construct(private MonotonicClock $clock, private int $nanoseconds)
    {
    }

    /**
     * Creates a Deadline from the current reading of a clock and the time allowed from it.
     *
     * <p>A limit too long for the clock ends at its greatest reading.</p>
     *
     * @param MonotonicClock $clock The clock that is read now and on every question to the deadline.
     * @param Elapsed $limit The time allowed, counted from now.
     * @return Deadline The created instance.
     */
    public static function after(MonotonicClock $clock, Elapsed $limit): Deadline
    {
        $reading = $clock->nanoseconds();

        return new Deadline(
            clock: $clock,
            nanoseconds: ($reading + min($limit->nanoseconds, (PHP_INT_MAX - $reading)))
        );
    }

    /**
     * Returns the Deadline that ends first.
     *
     * @param Deadline $other The deadline to compare against, measured by the same clock.
     * @return Deadline The other deadline when it ends before this one, otherwise this one.
     */
    public function earliest(Deadline $other): Deadline
    {
        return $other->nanoseconds < $this->nanoseconds ? $other : $this;
    }

    /**
     * Tells whether the time allowed is over.
     *
     * @return bool True from the exact moment of the deadline on, false before it.
     */
    public function hasPassed(): bool
    {
        return $this->clock->nanoseconds() >= $this->nanoseconds;
    }

    /**
     * Returns the time left until the deadline.
     *
     * @return Elapsed The time left, which is zero after the deadline.
     */
    public function remaining(): Elapsed
    {
        return Elapsed::fromNanoseconds(nanoseconds: max(0, ($this->nanoseconds - $this->clock->nanoseconds())));
    }
}
