<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

/**
 * A {@see WallClock} that always returns one chosen moment, for the tests of code that receives a clock.
 */
final readonly class FixedWallClock implements WallClock
{
    private function __construct(private Instant $moment)
    {
    }

    /**
     * Creates a FixedWallClock from the moment it returns.
     *
     * @param Instant $moment The moment every reading returns.
     * @return FixedWallClock The created clock.
     */
    public static function at(Instant $moment): FixedWallClock
    {
        return new FixedWallClock(moment: $moment);
    }

    public function now(): Instant
    {
        return $this->moment;
    }
}
