<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Exceptions\InvalidPeriod;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

final class PeriodTest extends TestCase
{
    public function testEqualsWhenSameBoundsThenIsTrue(): void
    {
        /** @Given two Periods over the same bounds, one of them written in another offset */
        $one = Period::from(
            from: Instant::fromString(value: '2026-02-17T08:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T09:00:00+00:00')
        );
        $other = Period::from(
            from: Instant::fromString(value: '2026-02-17T05:00:00-03:00'),
            to: Instant::fromString(value: '2026-02-17T09:00:00+00:00')
        );

        /** @Then they are equal by value, which only holds because Instant compares by value */
        self::assertTrue($one->equals(other: $other));
        self::assertSame($one->hashCode(), $other->hashCode());
    }

    public function testEqualsWhenDifferentBoundsThenIsFalse(): void
    {
        /** @Given two Periods that end at different moments */
        $one = Period::from(
            from: Instant::fromString(value: '2026-02-17T08:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T09:00:00+00:00')
        );
        $other = Period::from(
            from: Instant::fromString(value: '2026-02-17T08:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T10:00:00+00:00')
        );

        /** @Then they are not equal and the hash codes differ */
        self::assertFalse($one->equals(other: $other));
        self::assertNotSame($one->hashCode(), $other->hashCode());
    }

    public function testFromWhenValidRangeThenExposesBoundaries(): void
    {
        /** @Given an Instant at the start of the range */
        $from = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And an Instant at the end of the range */
        $to = Instant::fromString(value: '2026-02-17T11:00:00+00:00');

        /** @When creating a Period */
        $period = Period::from(from: $from, to: $to);

        /** @Then the period should expose the correct boundaries */
        self::assertSame('2026-02-17T10:00:00+00:00', $period->from->toIso8601());
        self::assertSame('2026-02-17T11:00:00+00:00', $period->to->toIso8601());
    }

    public function testContainsWhenInstantAtEndThenReturnsFalse(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking the end instant */
        $result = $period->contains(instant: Instant::fromString(value: '2026-02-17T11:00:00+00:00'));

        /** @Then the end should not be contained (exclusive) */
        self::assertFalse($result);
    }

    public function testContainsWhenInstantAtStartThenReturnsTrue(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking the start instant */
        $result = $period->contains(instant: Instant::fromString(value: '2026-02-17T10:00:00+00:00'));

        /** @Then the start should be contained (inclusive) */
        self::assertTrue($result);
    }

    public function testContainsWhenInstantInMiddleThenReturnsTrue(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking an instant in the middle */
        $result = $period->contains(instant: Instant::fromString(value: '2026-02-17T10:30:00+00:00'));

        /** @Then it should be contained */
        self::assertTrue($result);
    }

    public function testContainsWhenInstantAfterEndThenReturnsFalse(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking an instant after the end */
        $result = $period->contains(instant: Instant::fromString(value: '2026-02-17T11:00:01+00:00'));

        /** @Then it should not be contained */
        self::assertFalse($result);
    }

    public function testFromWhenStartEqualsEndThenThrowsInvalidPeriod(): void
    {
        /** @Given two instants at the same moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @Then an exception indicating that start must be before end should be thrown */
        $this->expectException(InvalidPeriod::class);

        /** @When creating a Period with equal boundaries */
        Period::from(from: $instant, to: $instant);
    }

    public function testOverlapsWithWhenPartialOverlapThenReturnsTrue(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $periodA = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @And a partially overlapping Period [10:30, 11:30) */
        $periodB = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:30:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:30:00+00:00')
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then both should detect overlap */
        self::assertTrue($overlaps);
        self::assertTrue($periodB->overlapsWith(other: $periodA));
    }

    public function testContainsWhenInstantBeforeStartThenReturnsFalse(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking an instant before the start */
        $result = $period->contains(instant: Instant::fromString(value: '2026-02-17T09:59:59+00:00'));

        /** @Then it should not be contained */
        self::assertFalse($result);
    }

    public function testFromWhenStartIsAfterEndThenThrowsInvalidPeriod(): void
    {
        /** @Given an Instant after the intended end */
        $from = Instant::fromString(value: '2026-02-17T11:00:00+00:00');

        /** @And an Instant before the intended start */
        $to = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @Then an exception indicating that start must be before end should be thrown */
        $this->expectException(InvalidPeriod::class);

        /** @When creating a Period with inverted boundaries */
        Period::from(from: $from, to: $to);
    }

    public function testOverlapsWithWhenAdjacentPeriodsThenReturnsFalse(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $periodA = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @And an adjacent Period [11:00, 12:00) */
        $periodB = Period::from(
            from: Instant::fromString(value: '2026-02-17T11:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T12:00:00+00:00')
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then they should not overlap (half-open intervals are disjoint when adjacent) */
        self::assertFalse($overlaps);
        self::assertFalse($periodB->overlapsWith(other: $periodA));
    }

    public function testOverlapsWithWhenDisjointPeriodsThenReturnsFalse(): void
    {
        /** @Given a Period [08:00, 09:00) */
        $periodA = Period::from(
            from: Instant::fromString(value: '2026-02-17T08:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T09:00:00+00:00')
        );

        /** @And a completely disjoint Period [14:00, 15:00) */
        $periodB = Period::from(
            from: Instant::fromString(value: '2026-02-17T14:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T15:00:00+00:00')
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then they should not overlap */
        self::assertFalse($overlaps);
        self::assertFalse($periodB->overlapsWith(other: $periodA));
    }

    public function testOverlapsWithWhenIdenticalPeriodsThenReturnsTrue(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $periodA = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @And an identical Period [10:00, 11:00) */
        $periodB = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then they should overlap */
        self::assertTrue($overlaps);
    }

    public function testStartingAtWhenValidDurationThenExposesBoundaries(): void
    {
        /** @Given a start Instant */
        $from = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a Duration of 30 minutes */
        $duration = Duration::fromMinutes(minutes: 30);

        /** @When creating a Period from start and Duration */
        $period = Period::startingAt(from: $from, duration: $duration);

        /** @Then the end should be 30 minutes after the start */
        self::assertSame('2026-02-17T10:00:00+00:00', $period->from->toIso8601());
        self::assertSame('2026-02-17T10:30:00+00:00', $period->to->toIso8601());
    }

    public function testOverlapsWithWhenOneContainsAnotherThenReturnsTrue(): void
    {
        /** @Given an outer Period [09:00, 12:00) */
        $outer = Period::from(
            from: Instant::fromString(value: '2026-02-17T09:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T12:00:00+00:00')
        );

        /** @And an inner Period [10:00, 11:00) fully contained */
        $inner = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When checking if the outer period overlaps the inner */
        $overlaps = $outer->overlapsWith(other: $inner);

        /** @Then both should detect overlap */
        self::assertTrue($overlaps);
        self::assertTrue($inner->overlapsWith(other: $outer));
    }

    public function testOverlapsWithWhenOverlappingPeriodsThenIsSymmetric(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $periodA = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @And an overlapping Period [10:30, 11:30) */
        $periodB = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:30:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:30:00+00:00')
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then overlap detection should be symmetric */
        self::assertSame($overlaps, $periodB->overlapsWith(other: $periodA));
    }

    public function testDurationWhenSpansOneHourThenReturnsExpectedSeconds(): void
    {
        /** @Given a Period spanning 1 hour */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @When getting the Duration */
        $duration = $period->duration();

        /** @Then the duration should be 3600 seconds */
        self::assertSame(3600, $duration->toSeconds());
    }

    public function testStartingAtWhenEndIsAfterYear9999ThenInvalidInstant(): void
    {
        /** @Given the latest supported second */
        $from = Instant::fromString(value: '9999-12-31T23:59:59+00:00');

        /** @And a Duration of one second */
        $duration = Duration::fromSeconds(seconds: 1);

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);

        /** @When creating the period */
        Period::startingAt(from: $from, duration: $duration);
    }

    public function testStartingAtWhenDurationIsZeroThenThrowsInvalidPeriod(): void
    {
        /** @Given a start Instant */
        $from = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @Then an exception indicating that duration must not be zero should be thrown */
        $this->expectException(InvalidPeriod::class);

        /** @When creating a Period with zero Duration */
        Period::startingAt(from: $from, duration: Duration::zero());
    }

    public function testDurationWhenCreatedFromAndStartingAtThenIsConsistent(): void
    {
        /** @Given a start Instant */
        $from = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And an end Instant */
        $to = Instant::fromString(value: '2026-02-17T11:30:00+00:00');

        /** @And a Period created via from() */
        $periodFromFrom = Period::from(from: $from, to: $to);

        /** @And a Period created via startingAt() with equivalent Duration */
        $periodFromStartingAt = Period::startingAt(from: $from, duration: Duration::fromMinutes(minutes: 90));

        /** @When getting the Duration of the Period created via from() */
        $duration = $periodFromFrom->duration();

        /** @Then both should have the same Duration */
        self::assertSame($duration->toSeconds(), $periodFromStartingAt->duration()->toSeconds());
    }

    public function testDurationWhenLastSecondIsUnfinishedThenItIsNotCounted(): void
    {
        /** @Given a Period that ends a fifth of a second after a whole second */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00.900000+00:00'),
            to: Instant::fromString(value: '2026-02-17T10:00:02.100000+00:00')
        );

        /** @When reading its Duration */
        $duration = $period->duration();

        /** @Then only the whole seconds are counted */
        self::assertSame(1, $duration->toSeconds());

        /** @And the period starting at the same moment with that duration does not end after the original */
        self::assertTrue($period->from->plus(duration: $duration)->isBeforeOrEqual(other: $period->to));
    }

    public function testOverlapsWithWhenNonOverlappingPeriodsThenIsSymmetric(): void
    {
        /** @Given a Period [08:00, 09:00) */
        $periodA = Period::startingAt(
            from: Instant::fromString(value: '2026-02-17T08:00:00+00:00'),
            duration: Duration::fromHours(hours: 1)
        );

        /** @And a non-overlapping Period [14:00, 15:00) */
        $periodB = Period::startingAt(
            from: Instant::fromString(value: '2026-02-17T14:00:00+00:00'),
            duration: Duration::fromHours(hours: 1)
        );

        /** @When checking if the periods overlap */
        $overlaps = $periodA->overlapsWith(other: $periodB);

        /** @Then they should not overlap */
        self::assertFalse($overlaps);

        /** @And the overlap check should be symmetric */
        self::assertSame($overlaps, $periodB->overlapsWith(other: $periodA));
    }

    public function testContainsWhenSingleInstantThenIsConsistentWithOverlaps(): void
    {
        /** @Given a Period [10:00, 11:00) */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
        );

        /** @And a contained Instant at 10:30 */
        $contained = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And a 1-second micro-period starting at that Instant */
        $microPeriod = Period::startingAt(from: $contained, duration: Duration::fromSeconds(seconds: 1));

        /** @When checking if the period contains the instant */
        $containsResult = $period->contains(instant: $contained);

        /** @Then the period should contain the instant */
        self::assertTrue($containsResult);

        /** @And it should overlap with the micro-period */
        self::assertTrue($period->overlapsWith(other: $microPeriod));
    }

    public function testDurationWhenPeriodOfThirtyMinutesThenConvertsToMinutes(): void
    {
        /** @Given a Period of 30 minutes */
        $period = Period::startingAt(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            duration: Duration::fromMinutes(minutes: 30)
        );

        /** @When getting the Duration */
        $duration = $period->duration();

        /** @Then the Duration should be convertible to minutes */
        self::assertSame(30, $duration->toMinutes());
    }

    public function testFromWhenBoundsAreInTheSameSecondThenMessageTellsThemApart(): void
    {
        /** @Given an Instant in the second half of a second */
        $from = Instant::fromString(value: '2026-02-17T10:00:00.5Z');

        /** @And an earlier Instant of the same second */
        $to = Instant::fromString(value: '2026-02-17T10:00:00.2Z');

        /** @Then the message of the exception should show the fraction of both */
        $this->expectException(InvalidPeriod::class);
        $template = 'Period start <%s> must be strictly before end <%s>.';
        $this->expectExceptionMessage(
            sprintf($template, '2026-02-17T10:00:00.500000+00:00', '2026-02-17T10:00:00.200000+00:00')
        );

        /** @When creating a Period from them */
        Period::from(from: $from, to: $to);
    }

    public function testStartingAtWhenDurationCrossesDayBoundaryThenEndsOnNextDay(): void
    {
        /** @Given a start near midnight */
        $from = Instant::fromString(value: '2026-02-17T23:00:00+00:00');

        /** @And a Duration that crosses the day */
        $duration = Duration::fromHours(hours: 2);

        /** @When creating a Period */
        $period = Period::startingAt(from: $from, duration: $duration);

        /** @Then the end should be on the next day */
        self::assertSame('2026-02-18T01:00:00+00:00', $period->to->toIso8601());
    }

    public function testDurationWhenPeriodCreatedFromStartingAtThenMatchesInputDuration(): void
    {
        /** @Given a Duration of 90 minutes */
        $inputDuration = Duration::fromMinutes(minutes: 90);

        /** @And a Period created from start and that Duration */
        $period = Period::startingAt(
            from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
            duration: $inputDuration
        );

        /** @When getting the Duration */
        $duration = $period->duration();

        /** @Then the duration should match the input */
        self::assertSame($inputDuration->toSeconds(), $duration->toSeconds());
    }
}
