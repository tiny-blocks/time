<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use Closure;

/**
 * Sleeper that suspends the process.
 *
 * <p>A pause is made of whole seconds and then the sub-second remainder, because a single <code>usleep()</code>
 * wraps past 4294967295 microseconds. The whole seconds are paused in chunks below the limit of
 * <code>sleep()</code>, so even the longest pause is waited in full.</p>
 */
final readonly class SystemSleeper implements Sleeper
{
    private const int LONGEST_PAUSE_SECONDS = 2147483647;
    private const int MICROSECONDS_PER_SECOND = 1_000_000;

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
        $seconds = intdiv($microseconds, self::MICROSECONDS_PER_SECOND);

        for (; $seconds > 0; $seconds -= self::LONGEST_PAUSE_SECONDS) {
            ($this->pauseSeconds)(min($seconds, self::LONGEST_PAUSE_SECONDS));
        }

        ($this->pauseMicroseconds)($microseconds % self::MICROSECONDS_PER_SECOND);
    }
}
