<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Elapsed;

final class ElapsedTest extends TestCase
{
    public function testEqualsWhenSameNanosecondsThenReturnsTrue(): void
    {
        /** @Given an Elapsed of 1,500,000 nanoseconds */
        $first = Elapsed::fromNanoseconds(nanoseconds: 1_500_000);

        /** @And another Elapsed of the same nanoseconds */
        $second = Elapsed::fromNanoseconds(nanoseconds: 1_500_000);

        /** @When comparing the two Elapsed instances for structural equality */
        $areEqual = $first->equals(other: $second);

        /** @Then the comparison returns true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDifferentNanosecondsThenReturnsFalse(): void
    {
        /** @Given an Elapsed of 1,500,000 nanoseconds */
        $first = Elapsed::fromNanoseconds(nanoseconds: 1_500_000);

        /** @And another Elapsed of a different nanoseconds count */
        $second = Elapsed::fromNanoseconds(nanoseconds: 2_000_000);

        /** @When comparing the two Elapsed instances for structural equality */
        $areEqual = $first->equals(other: $second);

        /** @Then the comparison returns false */
        self::assertFalse($areEqual);
    }

    public function testFromNanosecondsWhenZeroThenConvertsToZeroMilliseconds(): void
    {
        /** @Given an Elapsed of zero nanoseconds */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: 0);

        /** @When converting the Elapsed to milliseconds */
        $milliseconds = $elapsed->toMilliseconds();

        /** @Then the result is zero milliseconds */
        self::assertSame(0.0, $milliseconds);
    }

    public function testFromNanosecondsWhenConvertedToMillisecondsThenScalesByOneMillion(): void
    {
        /** @Given an Elapsed of 1,500,000 nanoseconds */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: 1_500_000);

        /** @When converting the Elapsed to milliseconds */
        $milliseconds = $elapsed->toMilliseconds();

        /** @Then the result equals one and a half milliseconds */
        self::assertSame(1.5, $milliseconds);
    }

    public function testFromNanosecondsWhenConvertedToMillisecondsThenRoundsToTwoDecimals(): void
    {
        /** @Given an Elapsed of 1,234,567 nanoseconds */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: 1_234_567);

        /** @When converting the Elapsed to milliseconds */
        $milliseconds = $elapsed->toMilliseconds();

        /** @Then the result is rounded to two decimal places */
        self::assertSame(1.23, $milliseconds);
    }

    public function testFromNanosecondsWhenConvertedToMillisecondsThenRoundsHalfAwayFromZero(): void
    {
        /** @Given an Elapsed of 1,235,000 nanoseconds */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: 1_235_000);

        /** @When converting the Elapsed to milliseconds */
        $milliseconds = $elapsed->toMilliseconds();

        /** @Then the second decimal rounds up */
        self::assertSame(1.24, $milliseconds);
    }

    public function testToMicrosecondsThenDropsTheRemainingNanoseconds(): void
    {
        /** @Given an Elapsed of 1,999 nanoseconds */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: 1_999);

        /** @When converting the Elapsed to microseconds */
        $microseconds = $elapsed->toMicroseconds();

        /** @Then only the whole microsecond is left */
        self::assertSame(1, $microseconds);
    }

    #[DataProvider('roundedDataProvider')]
    public function testToDurationThenRoundsUpToTheNextSecond(int $nanoseconds, int $expected): void
    {
        /** @Given an Elapsed */
        $elapsed = Elapsed::fromNanoseconds(nanoseconds: $nanoseconds);

        /** @When converting the Elapsed to a duration */
        $duration = $elapsed->toDuration();

        /** @Then the duration is never shorter than the interval */
        self::assertSame($expected, $duration->toSeconds());
    }

    #[DataProvider('durationsDataProvider')]
    public function testFromDurationThenHoldsItsNanoseconds(int $seconds, int $expected): void
    {
        /** @Given a duration */
        $duration = Duration::fromSeconds(seconds: $seconds);

        /** @When creating an Elapsed from it */
        $elapsed = Elapsed::fromDuration(duration: $duration);

        /** @Then it holds the duration in nanoseconds, up to the longest one that fits */
        self::assertSame($expected, $elapsed->nanoseconds);
    }

    public static function roundedDataProvider(): array
    {
        return [
            'Zero'             => ['nanoseconds' => 0, 'expected' => 0],
            'One nanosecond'   => ['nanoseconds' => 1, 'expected' => 1],
            'Exact second'     => ['nanoseconds' => 1_000_000_000, 'expected' => 1],
            'Just over second' => ['nanoseconds' => 1_000_000_001, 'expected' => 2]
        ];
    }

    public static function durationsDataProvider(): array
    {
        return [
            'Two seconds'     => ['seconds' => 2, 'expected' => 2_000_000_000],
            'Longest'         => ['seconds' => 9_223_372_036, 'expected' => 9_223_372_036_000_000_000],
            'Above the range' => ['seconds' => 9_223_372_037, 'expected' => 9_223_372_036_000_000_000]
        ];
    }
}
