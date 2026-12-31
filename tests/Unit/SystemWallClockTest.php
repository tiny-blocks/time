<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\SystemWallClock;

final class SystemWallClockTest extends TestCase
{
    public function testNowWhenReadThenReturnsTheCurrentMoment(): void
    {
        /** @Given a system wall clock */
        $clock = new SystemWallClock();

        /** @And the moment before reading it */
        $before = Instant::now();

        /** @When reading the clock */
        $now = $clock->now();

        /** @Then the reading is not before that moment */
        self::assertTrue($now->isAfterOrEqual(other: $before));

        /** @And it is not after the moment that follows it */
        self::assertTrue($now->isBeforeOrEqual(other: Instant::now()));
    }

    public function testUnixMicrosecondsWhenReadThenReturnsTheCurrentMoment(): void
    {
        /** @Given a system wall clock */
        $clock = new SystemWallClock();

        /** @And the moment before reading it */
        $before = Instant::now()->toUnixMicroseconds();

        /** @When reading the microseconds of the clock */
        $microseconds = $clock->unixMicroseconds();

        /** @Then the reading is not before that moment */
        self::assertGreaterThanOrEqual($before, $microseconds);

        /** @And it is not after the moment that follows it */
        self::assertLessThanOrEqual(Instant::now()->toUnixMicroseconds(), $microseconds);
    }
}
