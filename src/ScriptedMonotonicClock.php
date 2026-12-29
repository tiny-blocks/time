<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use SplQueue;

/**
 * A {@see MonotonicClock} that returns chosen readings, for the tests of code that measures time.
 */
final readonly class ScriptedMonotonicClock implements MonotonicClock
{
    /** @param SplQueue<int> $readings */
    private function __construct(private SplQueue $readings)
    {
    }

    /**
     * Creates a ScriptedMonotonicClock from the readings it returns, in order.
     *
     * <p>The last reading repeats for as long as the clock is read. Give them in ascending order, because a
     * monotonic clock never moves backward.</p>
     *
     * @param int $first The first reading, in nanoseconds.
     * @param int ...$following The readings after the first, in nanoseconds.
     * @return ScriptedMonotonicClock The created clock.
     */
    public static function reading(int $first, int ...$following): ScriptedMonotonicClock
    {
        /** @var SplQueue<int> $readings */
        $readings = new SplQueue();

        foreach ([$first, ...$following] as $reading) {
            $readings->enqueue($reading);
        }

        return new ScriptedMonotonicClock(readings: $readings);
    }

    public function nanoseconds(): int
    {
        return $this->readings->count() > 1 ? $this->readings->dequeue() : $this->readings->bottom();
    }
}
