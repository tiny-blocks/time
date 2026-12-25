<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

/**
 * Default {@see WallClock} backed by the clock of the operating system.
 */
final readonly class SystemWallClock implements WallClock
{
    public function now(): Instant
    {
        return Instant::now();
    }
}
