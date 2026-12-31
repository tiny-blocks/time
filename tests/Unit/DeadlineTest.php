<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Deadline;
use TinyBlocks\Time\Elapsed;
use TinyBlocks\Time\ScriptedMonotonicClock;

final class DeadlineTest extends TestCase
{
    #[DataProvider('readingsDataProvider')]
    public function testHasPassedWhenClockAdvancesThenIsTrueFromTheExactMoment(int $reading, bool $expected): void
    {
        /** @Given a clock that reads 100 at the start */
        $clock = ScriptedMonotonicClock::reading(100, $reading);

        /** @And a deadline 50 nanoseconds after it */
        $deadline = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 50));

        /** @When asking whether it has passed */
        $hasPassed = $deadline->hasPassed();

        /** @Then it has passed only from the moment of the deadline on */
        self::assertSame($expected, $hasPassed);
    }

    #[DataProvider('remainingDataProvider')]
    public function testRemainingWhenClockAdvancesThenIsNeverBelowZero(int $reading, int $expected): void
    {
        /** @Given a clock that reads 100 at the start */
        $clock = ScriptedMonotonicClock::reading(100, $reading);

        /** @And a deadline 50 nanoseconds after it */
        $deadline = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 50));

        /** @When reading the time left */
        $remaining = $deadline->remaining();

        /** @Then it is the distance to the deadline, or zero after it */
        self::assertSame($expected, $remaining->nanoseconds);
    }

    public function testAfterWhenLimitExceedsTheClockThenEndsAtItsGreatestReading(): void
    {
        /** @Given a clock that reads 100 and stays there */
        $clock = ScriptedMonotonicClock::reading(100);

        /** @And a deadline after the longest interval */
        $deadline = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: PHP_INT_MAX));

        /** @When reading the time left */
        $remaining = $deadline->remaining();

        /** @Then it reaches the greatest reading of the clock */
        self::assertSame((PHP_INT_MAX - 100), $remaining->nanoseconds);
    }

    #[DataProvider('pairsDataProvider')]
    public function testEarliestWhenTwoDeadlinesThenReturnsTheOneThatEndsFirst(
        int $limit,
        int $otherLimit,
        int $expected
    ): void {
        /** @Given a clock that stays at zero */
        $clock = ScriptedMonotonicClock::reading(0);

        /** @And a deadline */
        $deadline = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: $limit));

        /** @And another deadline */
        $other = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: $otherLimit));

        /** @When taking the earliest */
        $earliest = $deadline->earliest(other: $other);

        /** @Then it is the one with the shorter limit */
        self::assertSame($expected, $earliest->remaining()->nanoseconds);
    }

    public function testEarliestWhenBothEndTogetherThenReturnsTheSameDeadline(): void
    {
        /** @Given a clock that stays at zero */
        $clock = ScriptedMonotonicClock::reading(0);

        /** @And a deadline */
        $deadline = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 50));

        /** @And another one that ends at the same moment */
        $other = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 50));

        /** @When taking the earliest */
        $earliest = $deadline->earliest(other: $other);

        /** @Then the deadline that was asked is kept */
        self::assertSame($deadline, $earliest);
    }

    public static function pairsDataProvider(): array
    {
        return [
            'The other ends first' => ['limit' => 50, 'otherLimit' => 20, 'expected' => 20],
            'This one ends first'  => ['limit' => 20, 'otherLimit' => 50, 'expected' => 20]
        ];
    }

    public static function readingsDataProvider(): array
    {
        return [
            'Just before' => ['reading' => 149, 'expected' => false],
            'Exactly at'  => ['reading' => 150, 'expected' => true],
            'After'       => ['reading' => 151, 'expected' => true]
        ];
    }

    public static function remainingDataProvider(): array
    {
        return [
            'Just before' => ['reading' => 149, 'expected' => 1],
            'Exactly at'  => ['reading' => 150, 'expected' => 0],
            'After'       => ['reading' => 160, 'expected' => 0]
        ];
    }
}
