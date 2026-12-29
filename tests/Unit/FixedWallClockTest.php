<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\FixedWallClock;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

final class FixedWallClockTest extends TestCase
{
    public function testNowWhenReadTwiceThenReturnsTheSameMoment(): void
    {
        /** @Given a clock fixed at a moment with microseconds */
        $clock = FixedWallClock::at(moment: Instant::fromString(value: '2026-02-17T10:30:00.123456Z'));

        /** @When invoked twice */
        $first = $clock->now();
        $second = $clock->now();

        /** @Then both readings are the moment given to the clock */
        self::assertSame('2026-02-17T10:30:00.123456+00:00', $first->toIso8601(precision: Precision::Microseconds));
        self::assertTrue($second->equals(other: $first));
    }
}
