<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

/**
 * Source of the current moment on the calendar.
 *
 * <p>Code that depends on this contract instead of {@see Instant::now()} can run at any chosen moment, in a
 * test for example. Distinct from {@see MonotonicClock}, which measures elapsed time and has no calendar
 * meaning. A wall clock follows the system clock and may therefore move backward.</p>
 */
interface WallClock
{
    /**
     * Returns the current moment.
     *
     * @return Instant The current moment, in UTC with microsecond precision.
     */
    public function now(): Instant;
}
