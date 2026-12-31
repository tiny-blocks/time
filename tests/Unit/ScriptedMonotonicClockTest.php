<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\ScriptedMonotonicClock;

final class ScriptedMonotonicClockTest extends TestCase
{
    public function testNanosecondsWhenOneReadingGivenThenItRepeats(): void
    {
        /** @Given a clock scripted with a single reading */
        $clock = ScriptedMonotonicClock::reading(42);

        /** @When invoked twice */
        $first = $clock->nanoseconds();
        $second = $clock->nanoseconds();

        /** @Then both readings are the one given to the clock */
        self::assertSame([42, 42], [$first, $second]);
    }

    public function testNanosecondsWhenReadingsAreNamedThenFollowsTheirOrder(): void
    {
        /** @Given a clock scripted with readings that have names */
        $clock = ScriptedMonotonicClock::reading(first: 0, arrival: 1_000_000, departure: 7_000_000);

        /** @When invoked three times */
        $first = $clock->nanoseconds();
        $second = $clock->nanoseconds();
        $third = $clock->nanoseconds();

        /** @Then the readings come in the order they were given */
        self::assertSame([0, 1_000_000, 7_000_000], [$first, $second, $third]);
    }

    public function testNanosecondsWhenManyReadingsGivenThenFollowsTheScriptAndRepeatsTheLast(): void
    {
        /** @Given a clock scripted with three readings */
        $clock = ScriptedMonotonicClock::reading(0, 1_000_000, 7_000_000);

        /** @When invoked five times */
        $first = $clock->nanoseconds();
        $second = $clock->nanoseconds();
        $third = $clock->nanoseconds();
        $fourth = $clock->nanoseconds();
        $fifth = $clock->nanoseconds();

        /** @Then the readings come in order, and the last one repeats */
        self::assertSame([0, 1_000_000, 7_000_000, 7_000_000, 7_000_000], [$first, $second, $third, $fourth, $fifth]);
    }
}
