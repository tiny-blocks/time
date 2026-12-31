<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use Closure;
use TinyBlocks\Time\Internal\Pause;

/**
 * Sleeper that suspends the process.
 *
 * <p>A pause is made of whole seconds and then the sub-second remainder, because a single <code>usleep()</code>
 * wraps past 4294967295 microseconds. The whole seconds are paused in chunks below the limit of
 * <code>sleep()</code>, so even the longest pause is waited in full.</p>
 */
final readonly class SystemSleeper implements Sleeper
{
    private function __construct(private Closure $pauseSeconds, private Closure $pauseMicroseconds)
    {
    }

    /**
     * Creates a SystemSleeper that pauses through the given functions instead of sleep() and usleep().
     *
     * <p>The extension point for a runtime whose pauses must not block, such as a coroutine or async event
     * loop, or for pauses measured against another clock. The pause is still split into whole seconds,
     * in chunks the seconds function accepts, and a sub-second remainder.</p>
     *
     * @param Closure(int): mixed $pauseSeconds The pause for a number of whole seconds, never more than
     *                                          2147483647 at a time.
     * @param Closure(int): mixed $pauseMicroseconds The pause for a number of microseconds below a second.
     * @return SystemSleeper The created instance.
     */
    public static function using(Closure $pauseSeconds, Closure $pauseMicroseconds): SystemSleeper
    {
        return new SystemSleeper(pauseSeconds: $pauseSeconds, pauseMicroseconds: $pauseMicroseconds);
    }

    /**
     * Creates a SystemSleeper that pauses through <code>sleep()</code> and <code>usleep()</code>.
     *
     * @return SystemSleeper The created instance.
     */
    public static function create(): SystemSleeper
    {
        return SystemSleeper::using(pauseSeconds: sleep(...), pauseMicroseconds: usleep(...));
    }

    public function sleep(int $microseconds): void
    {
        Pause::of(microseconds: $microseconds)->through(
            pauseSeconds: $this->pauseSeconds,
            pauseMicroseconds: $this->pauseMicroseconds
        );
    }
}
