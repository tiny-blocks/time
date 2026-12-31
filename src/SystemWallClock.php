<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

/**
 * Default {@see WallClock} backed by the clock of the operating system.
 */
final readonly class SystemWallClock implements WallClock
{
    private const int MICROSECONDS_PER_SECOND = 1_000_000;

    public function now(): Instant
    {
        return Instant::now();
    }

    /**
     * Reads the clock as the number of microseconds since the Unix epoch, without creating an {@see Instant}.
     *
     * <p>Use it where the moment is read for every value generated, as in an identifier ordered by time.</p>
     *
     * @return int The microseconds since the Unix epoch.
     */
    public function unixMicroseconds(): int
    {
        ['sec' => $seconds, 'usec' => $microseconds] = gettimeofday();

        return (($seconds * self::MICROSECONDS_PER_SECOND) + $microseconds);
    }
}
