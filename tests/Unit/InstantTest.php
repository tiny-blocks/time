<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Exceptions\InvalidLocalDate;
use TinyBlocks\Time\Exceptions\InvalidSeconds;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;
use TinyBlocks\Time\Timezone;

final class InstantTest extends TestCase
{
    public function testNowThenTimezoneIsUtc(): void
    {
        /** @When creating an Instant from now */
        $instant = Instant::now();

        /** @Then the DateTimeImmutable timezone should be UTC */
        self::assertSame('UTC', $instant->toDateTimeImmutable()->getTimezone()->getName());
    }

    public function testEqualsWhenSameMomentThenIsTrue(): void
    {
        /** @Given two Instants built separately from the same moment */
        $one = Instant::fromString(value: '2026-02-17T08:27:21.106011+00:00');
        $other = Instant::fromString(value: '2026-02-17T08:27:21.106011+00:00');

        /** @Then they are equal by value and share the hash code */
        self::assertTrue($one->equals(other: $other));
        self::assertSame($one->hashCode(), $other->hashCode());
    }

    public function testIsAfterWhenLaterThenReturnsTrue(): void
    {
        /** @Given a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the later instant is after the earlier */
        $isAfter = $later->isAfter(other: $earlier);

        /** @Then the later instant should be after the earlier */
        self::assertTrue($isAfter);
    }

    public function testIsAfterWhenEqualThenReturnsFalse(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And another Instant at the same moment */
        $same = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the instant is after the other */
        $isAfter = $instant->isAfter(other: $same);

        /** @Then isAfter should return false for equal instants */
        self::assertFalse($isAfter);
    }

    #[DataProvider('invalidStringsDataProvider')]
    public function testTryFromStringWhenInvalidThenNull(string $value): void
    {
        /** @Given a string that is not a date-time in a supported format */
        /** @When trying to create an Instant from it */
        $instant = Instant::tryFromString(value: $value);

        /** @Then there is no Instant */
        self::assertNull($instant);
    }

    public function testIsBeforeWhenEqualThenReturnsFalse(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And another Instant at the same moment */
        $same = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the instant is before the other */
        $isBefore = $instant->isBefore(other: $same);

        /** @Then isBefore should return false for equal instants */
        self::assertFalse($isBefore);
    }

    public function testIsBeforeWhenLaterThenReturnsFalse(): void
    {
        /** @Given a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the later instant is before the earlier */
        $isBefore = $later->isBefore(other: $earlier);

        /** @Then the later instant should not be before the earlier */
        self::assertFalse($isBefore);
    }

    public function testIsAfterWhenEarlierThenReturnsFalse(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When checking whether the earlier instant is after the later */
        $isAfter = $earlier->isAfter(other: $later);

        /** @Then the earlier instant should not be after the later */
        self::assertFalse($isAfter);
    }

    public function testIsBeforeWhenEarlierThenReturnsTrue(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When checking whether the earlier instant is before the later */
        $isBefore = $earlier->isBefore(other: $later);

        /** @Then the earlier instant should be before the later */
        self::assertTrue($isBefore);
    }

    public function testNowThenProducesOrderedUtcInstances(): void
    {
        /** @When invoked twice in rapid succession */
        $first = Instant::now();
        $second = Instant::now();

        /** @Then both should be valid Instants in UTC */
        self::assertSame('UTC', $first->toDateTimeImmutable()->getTimezone()->getName());
        self::assertSame('UTC', $second->toDateTimeImmutable()->getTimezone()->getName());

        /** @And the second should not be before the first */
        self::assertGreaterThanOrEqual(
            $first->toDateTimeImmutable()->format('U.u'),
            $second->toDateTimeImmutable()->format('U.u')
        );
    }

    public function testEqualsWhenDifferentMomentThenIsFalse(): void
    {
        /** @Given two Instants one microsecond apart */
        $one = Instant::fromString(value: '2026-02-17T08:27:21.106011+00:00');
        $other = Instant::fromString(value: '2026-02-17T08:27:21.106012+00:00');

        /** @Then they are not equal and the hash codes differ */
        self::assertFalse($one->equals(other: $other));
        self::assertNotSame($one->hashCode(), $other->hashCode());
    }

    public function testNowThenIso8601HasNoFractionalSeconds(): void
    {
        /** @Given an Instant created from now */
        $instant = Instant::now();

        /** @When formatting as ISO 8601 */
        $iso = $instant->toIso8601();

        /** @Then the output should match YYYY-MM-DDTHH:MM:SS+00:00 without fractions */
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $iso);
    }

    public function testPlusYearsWhenNoZoneThenCalendarIsUtc(): void
    {
        /** @Given an Instant on the leap day in UTC, still on February 28 west of it */
        $instant = Instant::fromString(value: '2028-02-29T01:00:00+00:00');

        /** @When adding one year without a zone */
        $shifted = $instant->plusYears(years: 1);

        /** @Then the date of UTC is the one that was shifted */
        self::assertSame('2029-02-28T01:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenNoZoneThenCalendarIsUtc(): void
    {
        /** @Given an Instant on January 31 in UTC, still on January 30 west of it */
        $instant = Instant::fromString(value: '2026-01-31T01:00:00+00:00');

        /** @When adding one month without a zone */
        $shifted = $instant->plusMonths(months: 1);

        /** @Then the date of UTC is the one that was shifted */
        self::assertSame('2026-02-28T01:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusYearsWhenCommonDateThenShiftsYear(): void
    {
        /** @Given an Instant on a common day */
        $instant = Instant::fromString(value: '2026-05-15T10:00:00+00:00');

        /** @When adding two years */
        $shifted = $instant->plusYears(years: 2);

        /** @Then the year is shifted forward, and the time of day is preserved */
        self::assertSame('2028-05-15T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testCompareToWhenSameMomentThenReturnsZero(): void
    {
        /** @Given an instant */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00.123456Z');

        /** @When comparing it with the same moment written in another offset */
        $comparison = $instant->compareTo(other: Instant::fromString(value: '2026-02-17T07:30:00.123456-03:00'));

        /** @Then the result is zero */
        self::assertSame(0, $comparison);
    }

    public function testIsAfterOrEqualWhenEqualThenReturnsTrue(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And another Instant at the same moment */
        $same = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the instant is after or equal to the other */
        $isAfterOrEqual = $instant->isAfterOrEqual(other: $same);

        /** @Then isAfterOrEqual should return true for equal instants */
        self::assertTrue($isAfterOrEqual);
    }

    public function testIsAfterOrEqualWhenLaterThenReturnsTrue(): void
    {
        /** @Given a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the later instant is after or equal to the earlier */
        $isAfterOrEqual = $later->isAfterOrEqual(other: $earlier);

        /** @Then the later instant should be after or equal to the earlier */
        self::assertTrue($isAfterOrEqual);
    }

    public function testMinusYearsWhenCommonDateThenShiftsYear(): void
    {
        /** @Given an Instant on a common day */
        $instant = Instant::fromString(value: '2026-05-15T10:00:00+00:00');

        /** @When subtracting two years */
        $shifted = $instant->minusYears(years: 2);

        /** @Then the year is shifted backward, and the time of day is preserved */
        self::assertSame('2024-05-15T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenNoZoneThenReanchorsInUtc(): void
    {
        /** @Given an Instant on the last day of a 31-day month */
        $instant = Instant::fromString(value: '2026-01-31T10:00:00+00:00');

        /** @When adding one month without a zone, defaulting to UTC */
        $shifted = $instant->plusMonths(months: 1);

        /** @Then the date is shifted and clamped while the time of day is preserved */
        self::assertSame('2026-02-28T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testIsBeforeOrEqualWhenEqualThenReturnsTrue(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And another Instant at the same moment */
        $same = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the instant is before or equal to the other */
        $isBeforeOrEqual = $instant->isBeforeOrEqual(other: $same);

        /** @Then isBeforeOrEqual should return true for equal instants */
        self::assertTrue($isBeforeOrEqual);
    }

    public function testPlusWhenZeroDurationThenReturnsSameTime(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When adding zero Duration */
        $shifted = $instant->plus(duration: Duration::zero());

        /** @Then the result should be the same time */
        self::assertSame('2026-02-17T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusYearsWhenLeapDayThenClampsToLastDay(): void
    {
        /** @Given an Instant on the leap day of a leap year */
        $instant = Instant::fromString(value: '2024-02-29T10:00:00+00:00');

        /** @When adding one year to a common year */
        $shifted = $instant->plusYears(years: 1);

        /** @Then the day is clamped to the last day of February, and the time is preserved */
        self::assertSame('2025-02-28T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testIsBeforeOrEqualWhenLaterThenReturnsFalse(): void
    {
        /** @Given a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When checking whether the later instant is before or equal to the earlier */
        $isBeforeOrEqual = $later->isBeforeOrEqual(other: $earlier);

        /** @Then the later instant should not be before or equal to the earlier */
        self::assertFalse($isBeforeOrEqual);
    }

    public function testMinusMonthsWhenNegativeThenShiftsForward(): void
    {
        /** @Given an Instant on the last day of a 31-day month */
        $instant = Instant::fromString(value: '2026-01-31T10:00:00+00:00');

        /** @When subtracting -1 month (equivalent to adding 1) */
        $shifted = $instant->minusMonths(months: -1);

        /** @Then the date is shifted forward and clamped while the time is preserved */
        self::assertSame('2026-02-28T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testMinusWhenZeroDurationThenReturnsSameTime(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When subtracting zero Duration */
        $shifted = $instant->minus(duration: Duration::zero());

        /** @Then the result should be the same time */
        self::assertSame('2026-02-17T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testMinusYearsWhenLeapDayThenClampsToLastDay(): void
    {
        /** @Given an Instant on the leap day of a leap year */
        $instant = Instant::fromString(value: '2024-02-29T10:00:00+00:00');

        /** @When subtracting one year to a common year */
        $shifted = $instant->minusYears(years: 1);

        /** @Then the day is clamped to the last day of February, and the time is preserved */
        self::assertSame('2023-02-28T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testIsAfterOrEqualWhenEarlierThenReturnsFalse(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When checking whether the earlier instant is after or equal to the later */
        $isAfterOrEqual = $earlier->isAfterOrEqual(other: $later);

        /** @Then the earlier instant should not be after or equal to the later */
        self::assertFalse($isAfterOrEqual);
    }

    public function testIsBeforeOrEqualWhenEarlierThenReturnsTrue(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When checking whether the earlier instant is before or equal to the later */
        $isBeforeOrEqual = $earlier->isBeforeOrEqual(other: $later);

        /** @Then the earlier instant should be before or equal to the later */
        self::assertTrue($isBeforeOrEqual);
    }

    public function testPlusWhenDurationProvidedThenShiftsForward(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a Duration of 30 minutes */
        $duration = Duration::fromMinutes(minutes: 30);

        /** @When adding the Duration */
        $shifted = $instant->plus(duration: $duration);

        /** @Then the result should be 30 minutes later */
        self::assertSame('2026-02-17T10:30:00+00:00', $shifted->toIso8601());
    }

    #[DataProvider('validDatabaseStringsDataProvider')]
    public function testTryFromStringWhenValidThenInstantIsCreated(string $value, string $expectedIso8601): void
    {
        /** @Given a string in a supported format */
        /** @When trying to create an Instant from it */
        $instant = Instant::tryFromString(value: $value);

        /** @Then the Instant denotes the moment of the string */
        self::assertSame($expectedIso8601, $instant?->toIso8601());
    }

    public function testDurationUntilWhenSameInstantThenReturnsZero(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And another Instant at the same moment */
        $same = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When measuring the duration between them */
        $duration = $instant->durationUntil(other: $same);

        /** @Then the duration between them should be zero */
        self::assertSame(0, $duration->toSeconds());
        self::assertTrue($duration->isZero());
    }

    public function testFromStringWhenUtcOffsetThenRemainsUnchanged(): void
    {
        /** @When creating an Instant from a string already in UTC */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @Then the ISO 8601 output should remain unchanged */
        self::assertSame('2026-02-17T10:30:00+00:00', $instant->toIso8601());
    }

    public function testMinusWhenDurationProvidedThenShiftsBackward(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And a Duration of 30 minutes */
        $duration = Duration::fromMinutes(minutes: 30);

        /** @When subtracting the Duration */
        $shifted = $instant->minus(duration: $duration);

        /** @Then the result should be 30 minutes earlier */
        self::assertSame('2026-02-17T10:00:00+00:00', $shifted->toIso8601());
    }

    #[DataProvider('orderedMomentsDataProvider')]
    public function testCompareToWhenOtherIsLaterThenReturnsNegative(Instant $earlier, Instant $later): void
    {
        /** @Given two instants whose order on the timeline is known */
        /** @When comparing the earlier with the later */
        $comparison = $earlier->compareTo(other: $later);

        /** @Then the result is a negative number */
        self::assertLessThan(0, $comparison);
    }

    public function testDurationUntilWhenSwappedThenReturnsSameValue(): void
    {
        /** @Given an Instant at 10:00 */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And an Instant at 11:00 */
        $later = Instant::fromString(value: '2026-02-17T11:00:00+00:00');

        /** @When measuring the duration from the earlier to the later */
        $duration = $earlier->durationUntil(other: $later);

        /** @Then the duration should equal the duration measured in the opposite direction */
        self::assertSame($duration->toSeconds(), $later->durationUntil(other: $earlier)->toSeconds());
    }

    public function testFromDateTimeWhenZoneIsNotUtcThenMomentIsKept(): void
    {
        /** @Given a native date-time in a timezone behind UTC */
        $dateTime = new DateTimeImmutable('2026-02-17 10:30:00.123456', new DateTimeZone('America/Sao_Paulo'));

        /** @When creating an Instant from it */
        $instant = Instant::fromDateTime(dateTime: $dateTime);

        /** @Then the Instant is the same moment in UTC, with its microseconds */
        self::assertSame(
            '2026-02-17T13:30:00.123456+00:00',
            $instant->toIso8601(precision: Precision::Microseconds)
        );
    }

    public function testMinusMonthsWhenDefaultZoneThenShiftsBackward(): void
    {
        /** @Given an Instant on the last day of a 31-day month */
        $instant = Instant::fromString(value: '2026-03-31T10:00:00+00:00');

        /** @When subtracting one month without a zone, defaulting to UTC */
        $shifted = $instant->minusMonths(months: 1);

        /** @Then the date is shifted backward and clamped while the time is preserved */
        self::assertSame('2026-02-28T10:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusWhenCrossesDayBoundaryThenReturnsNextDay(): void
    {
        /** @Given an Instant near the end of the day */
        $instant = Instant::fromString(value: '2026-02-17T23:30:00+00:00');

        /** @When adding 1 hour */
        $shifted = $instant->plus(duration: Duration::fromHours(hours: 1));

        /** @Then the result should cross into the next day */
        self::assertSame('2026-02-18T00:30:00+00:00', $shifted->toIso8601());
    }

    public function testPlusWhenMomentIsLatestSupportedThenReadsBack(): void
    {
        /** @Given an Instant one second before the latest supported second */
        $instant = Instant::fromString(value: '9999-12-31T23:59:58.999999+00:00');

        /** @When adding one second */
        $shifted = $instant->plus(duration: Duration::fromSeconds(seconds: 1));

        /** @Then the latest supported moment is reached and reads back with its microseconds */
        self::assertSame(
            '9999-12-31T23:59:59.999999+00:00',
            $shifted->toIso8601(precision: Precision::Microseconds)
        );
    }

    public function testToDatabaseTextWhenReadBackThenInstantIsEqual(): void
    {
        /** @Given an Instant with microseconds in a year with leading zeros */
        $instant = Instant::fromString(value: '0026-02-17T10:30:00.272097Z');

        /** @When reading back its database text */
        $restored = Instant::fromString(value: $instant->toDatabaseText());

        /** @Then the Instant is equal to the original */
        self::assertTrue($restored->equals(other: $instant));
    }

    public function testEqualsWhenSameMomentInAnotherOffsetThenIsTrue(): void
    {
        /** @Given two Instants for the same moment written in different offsets */
        $one = Instant::fromString(value: '2026-02-17T08:27:21+00:00');
        $other = Instant::fromString(value: '2026-02-17T05:27:21-03:00');

        /** @Then they are equal by value, because the state is normalized to UTC */
        self::assertTrue($one->equals(other: $other));
        self::assertSame($one->hashCode(), $other->hashCode());
    }

    public function testFromStringWhenDatabaseFormatThenTimezoneIsUtc(): void
    {
        /** @Given a database date-time string */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

        /** @When converting to DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the timezone should be UTC */
        self::assertSame('UTC', $dateTime->getTimezone()->getName());
    }

    #[DataProvider('invalidStringsDataProvider')]
    public function testFromStringWhenInvalidThenThrowsInvalidInstant(string $value): void
    {
        /** @Then an exception indicating that the value could not be decoded into a valid instant should be thrown */
        $this->expectException(InvalidInstant::class);
        $template = 'The value <%s> could not be decoded into a valid instant.';
        $this->expectExceptionMessage(sprintf($template, $value));

        /** @When trying to create an Instant from the invalid string */
        Instant::fromString(value: $value);
    }

    #[DataProvider('boundaryStringsDataProvider')]
    public function testFromStringWhenMomentIsAtBoundaryThenReadsBack(string $value, string $expectedIso8601): void
    {
        /** @Given an Instant created from a string at the boundary of the supported range */
        $instant = Instant::fromString(value: $value);

        /** @When formatting as ISO 8601 with microseconds */
        $iso = $instant->toIso8601(precision: Precision::Microseconds);

        /** @Then the output should denote the same moment in UTC */
        self::assertSame($expectedIso8601, $iso);
    }

    public function testToDatabaseTextThenMicrosecondsAreWrittenInUtc(): void
    {
        /** @Given an Instant read from a text with an offset and a fraction */
        $instant = Instant::fromString(value: '2026-02-17T07:30:00.272-03:00');

        /** @When writing it as a database text */
        $text = $instant->toDatabaseText();

        /** @Then the text is in UTC, with six fraction digits and no offset */
        self::assertSame('2026-02-17 10:30:00.272000', $text);
    }

    public function testToIso8601WhenNoPrecisionThenDefaultsToSeconds(): void
    {
        /** @Given an Instant created from a database string with microseconds */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

        /** @When formatting without specifying a precision */
        $iso = $instant->toIso8601();

        /** @Then the output should match the seconds-only format */
        self::assertSame('2026-02-17T08:27:21+00:00', $iso);
    }

    #[DataProvider('orderedMomentsDataProvider')]
    public function testCompareToWhenOtherIsEarlierThenReturnsPositive(Instant $earlier, Instant $later): void
    {
        /** @Given two instants whose order on the timeline is known */
        /** @When comparing the later with the earlier */
        $comparison = $later->compareTo(other: $earlier);

        /** @Then the result is a positive number */
        self::assertGreaterThan(0, $comparison);
    }

    public function testPlusMonthsWhenZeroThenReturnsEquivalentInstant(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-05-23T10:00:00+00:00');

        /** @When adding zero months */
        $shifted = $instant->plusMonths(months: 0);

        /** @Then the result is an equivalent instant */
        self::assertSame('2026-05-23T10:00:00+00:00', $shifted->toIso8601());
    }

    #[DataProvider('unmovedInstantsDataProvider')]
    public function testPlusYearsWhenShiftIsZeroThenInstantIsUnchanged(string $value, string $identifier): void
    {
        /** @Given an Instant in a fall-back overlap or at a limit of the supported range */
        $instant = Instant::fromString(value: $value);

        /** @When adding zero years re-anchored in that timezone */
        $shifted = $instant->plusYears(years: 0, zone: Timezone::from(identifier: $identifier));

        /** @Then the moment does not move */
        self::assertSame($value, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('unreachableStringsDataProvider')]
    public function testTryFromStringWhenMomentIsAfterYear9999ThenNull(string $value): void
    {
        /** @Given a well-formed string whose moment in UTC falls after the year 9999 */
        /** @When trying to create an Instant from it */
        $instant = Instant::tryFromString(value: $value);

        /** @Then there is no Instant */
        self::assertNull($instant);
    }

    public function testFromStringWhenNegativeOffsetThenNormalizesToUtc(): void
    {
        /** @When creating an Instant from a string with a negative offset */
        $instant = Instant::fromString(value: '2026-02-17T07:00:00-05:00');

        /** @Then the ISO 8601 output should be normalized to UTC */
        self::assertSame('2026-02-17T12:00:00+00:00', $instant->toIso8601());
    }

    public function testFromStringWhenPositiveOffsetThenNormalizesToUtc(): void
    {
        /** @When creating an Instant from a string with a positive offset */
        $instant = Instant::fromString(value: '2026-02-17T18:00:00+03:00');

        /** @Then the ISO 8601 output should be normalized to UTC */
        self::assertSame('2026-02-17T15:00:00+00:00', $instant->toIso8601());

        /** @And the DateTimeImmutable timezone should be UTC */
        self::assertSame('UTC', $instant->toDateTimeImmutable()->getTimezone()->getName());
    }

    public function testMinusWhenMomentIsEarliestTimestampThenReadsBack(): void
    {
        /** @Given an Instant one second before the epoch */
        $instant = Instant::fromUnixSeconds(seconds: -1);

        /** @When subtracting the longest Duration */
        $shifted = $instant->minus(duration: Duration::fromSeconds(seconds: PHP_INT_MAX));

        /** @Then the earliest timestamp an integer holds is reached and reads back */
        self::assertSame(PHP_INT_MIN, $shifted->toUnixSeconds());
    }

    #[DataProvider('unmovedInstantsDataProvider')]
    public function testMinusYearsWhenShiftIsZeroThenInstantIsUnchanged(string $value, string $identifier): void
    {
        /** @Given an Instant in a fall-back overlap or at a limit of the supported range */
        $instant = Instant::fromString(value: $value);

        /** @When subtracting zero years re-anchored in that timezone */
        $shifted = $instant->minusYears(years: 0, zone: Timezone::from(identifier: $identifier));

        /** @Then the moment does not move */
        self::assertSame($value, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('unmovedInstantsDataProvider')]
    public function testPlusMonthsWhenShiftIsZeroThenInstantIsUnchanged(string $value, string $identifier): void
    {
        /** @Given an Instant in a fall-back overlap or at a limit of the supported range */
        $instant = Instant::fromString(value: $value);

        /** @When adding zero months re-anchored in that timezone */
        $shifted = $instant->plusMonths(months: 0, zone: Timezone::from(identifier: $identifier));

        /** @Then the moment does not move */
        self::assertSame($value, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    public function testPlusWhenLargeDurationThenShiftsForwardCorrectly(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When adding 1 day */
        $shifted = $instant->plus(duration: Duration::fromDays(days: 1));

        /** @Then the result should be exactly one day later */
        self::assertSame('2026-02-18T10:00:00+00:00', $shifted->toIso8601());
    }

    #[DataProvider('unreachableDurationsDataProvider')]
    public function testPlusWhenMomentIsAfterYear9999ThenInvalidInstant(string $value, int $seconds): void
    {
        /** @Given an Instant */
        $instant = Instant::fromString(value: $value);

        /** @And a Duration reaching past the year 9999 */
        $duration = Duration::fromSeconds(seconds: $seconds);

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When adding the duration */
        $instant->plus(duration: $duration);
    }

    #[DataProvider('wallClocksDataProvider')]
    public function testToTimeOfDayWhenZoneProvidedThenReturnsWallClock(
        string $value,
        string $identifier,
        string $expectedTimeOfDay
    ): void {
        /** @Given an Instant created from the string */
        $instant = Instant::fromString(value: $value);

        /** @And the timezone the wall clock is read in */
        $zone = Timezone::from(identifier: $identifier);

        /** @When projecting the instant into a time of day */
        $timeOfDay = $instant->toTimeOfDay(zone: $zone);

        /** @Then the time of day is the one the wall clock of that timezone shows */
        self::assertSame($expectedTimeOfDay, $timeOfDay->toString());
    }

    #[DataProvider('unmovedInstantsDataProvider')]
    public function testMinusMonthsWhenShiftIsZeroThenInstantIsUnchanged(string $value, string $identifier): void
    {
        /** @Given an Instant in a fall-back overlap or at a limit of the supported range */
        $instant = Instant::fromString(value: $value);

        /** @When subtracting zero months re-anchored in that timezone */
        $shifted = $instant->minusMonths(months: 0, zone: Timezone::from(identifier: $identifier));

        /** @Then the moment does not move */
        self::assertSame($value, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    public function testPlusWhenDurationProvidedThenPreservesUtcTimezone(): void
    {
        /** @Given an Instant in UTC */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When adding a Duration */
        $shifted = $instant->plus(duration: Duration::fromMinutes(minutes: 90));

        /** @Then the result should remain in UTC */
        self::assertSame('UTC', $shifted->toDateTimeImmutable()->getTimezone()->getName());
    }

    public function testPlusYearsWhenZoneProvidedThenReanchorsInThatZone(): void
    {
        /** @Given an Instant whose Tokyo local date is the leap day but whose UTC date is not */
        $instant = Instant::fromString(value: '2024-02-28T20:00:00+00:00');

        /** @And the Tokyo timezone */
        $zone = Timezone::from(identifier: 'Asia/Tokyo');

        /** @When adding one year re-anchored in Tokyo */
        $shifted = $instant->plusYears(years: 1, zone: $zone);

        /** @Then the shift follows the Tokyo local date, clamped, and normalizes back to UTC */
        self::assertSame('2025-02-27T20:00:00+00:00', $shifted->toIso8601());
    }

    public function testFromDateTimeWhenOffsetHasSecondsThenMomentIsExact(): void
    {
        /** @Given a mutable date-time in a timezone that was 44 minutes and 30 seconds behind UTC */
        $dateTime = new DateTime('1971-05-23 00:00:00.5', new DateTimeZone('Africa/Monrovia'));

        /** @When creating an Instant from it */
        $instant = Instant::fromDateTime(dateTime: $dateTime);

        /** @Then the seconds of the offset are part of the moment */
        self::assertSame(
            '1971-05-23T00:44:30.500000+00:00',
            $instant->toIso8601(precision: Precision::Microseconds)
        );
    }

    public function testFromUnixSecondsWhenEpochThenReturnsUnixEpochInUtc(): void
    {
        /** @When creating an Instant from Unix timestamp zero (epoch) */
        $instant = Instant::fromUnixSeconds(seconds: 0);

        /** @Then the ISO 8601 output should be the Unix epoch in UTC */
        self::assertSame('1970-01-01T00:00:00+00:00', $instant->toIso8601());

        /** @And the Unix seconds should be zero */
        self::assertSame(0, $instant->toUnixSeconds());
    }

    public function testMinusWhenCrossesDayBoundaryThenReturnsPreviousDay(): void
    {
        /** @Given an Instant at the start of the day */
        $instant = Instant::fromString(value: '2026-02-17T00:30:00+00:00');

        /** @When subtracting 1 hour */
        $shifted = $instant->minus(duration: Duration::fromHours(hours: 1));

        /** @Then the result should cross into the previous day */
        self::assertSame('2026-02-16T23:30:00+00:00', $shifted->toIso8601());
    }

    public function testMinusWhenDurationProvidedThenPreservesUtcTimezone(): void
    {
        /** @Given an Instant in UTC */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When subtracting a Duration */
        $shifted = $instant->minus(duration: Duration::fromMinutes(minutes: 90));

        /** @Then the result should remain in UTC */
        self::assertSame('UTC', $shifted->toDateTimeImmutable()->getTimezone()->getName());
    }

    public function testPlusMonthsWhenZoneProvidedThenReanchorsInThatZone(): void
    {
        /** @Given an Instant whose local date in Tokyo differs from its UTC date */
        $instant = Instant::fromString(value: '2026-01-30T20:00:00+00:00');

        /** @And the Tokyo timezone */
        $zone = Timezone::from(identifier: 'Asia/Tokyo');

        /** @When adding one month re-anchored in Tokyo */
        $shifted = $instant->plusMonths(months: 1, zone: $zone);

        /** @Then the shift follows the Tokyo local date, clamped, and normalizes back to UTC */
        self::assertSame('2026-02-27T20:00:00+00:00', $shifted->toIso8601());
    }

    public function testPlusWhenPositiveDurationThenResultIsAfterOriginal(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When adding a positive Duration */
        $later = $instant->plus(duration: Duration::fromMinutes(minutes: 30));

        /** @Then the result should be after the original */
        self::assertTrue($later->isAfter(other: $instant));
        self::assertTrue($instant->isBefore(other: $later));
    }

    public function testToDateTimeImmutableWhenNonUtcOffsetThenReturnsUtc(): void
    {
        /** @Given an Instant created from a string with a non-UTC offset */
        $instant = Instant::fromString(value: '2026-02-17T15:30:00+05:00');

        /** @When converting to DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the timezone should be UTC */
        self::assertSame('UTC', $dateTime->getTimezone()->getName());

        /** @And the date-time should reflect the UTC-converted value */
        self::assertSame('2026-02-17T10:30:00', $dateTime->format('Y-m-d\TH:i:s'));
    }

    public function testFromStringWhenMaxNegativeOffsetThenNormalizesToUtc(): void
    {
        /** @When creating an Instant from a string with the maximum negative UTC offset (-12:00) */
        $instant = Instant::fromString(value: '2026-02-16T12:00:00-12:00');

        /** @Then the ISO 8601 output should be normalized to UTC */
        self::assertSame('2026-02-17T00:00:00+00:00', $instant->toIso8601());
    }

    public function testFromStringWhenMaxPositiveOffsetThenNormalizesToUtc(): void
    {
        /** @When creating an Instant from a string with the maximum positive UTC offset (+14:00) */
        $instant = Instant::fromString(value: '2026-02-17T14:00:00+14:00');

        /** @Then the ISO 8601 output should be normalized to UTC */
        self::assertSame('2026-02-17T00:00:00+00:00', $instant->toIso8601());
    }

    #[DataProvider('boundaryUnixSecondsDataProvider')]
    public function testFromUnixSecondsWhenMomentIsAtBoundaryThenReadsBack(int $seconds, string $expectedIso8601): void
    {
        /** @Given an Instant created from a Unix timestamp at the boundary of the supported range */
        $instant = Instant::fromUnixSeconds(seconds: $seconds);

        /** @When formatting as ISO 8601 */
        $iso = $instant->toIso8601();

        /** @Then the output should denote that moment, and the timestamp should round-trip */
        self::assertSame($expectedIso8601, $iso);
        self::assertSame($seconds, $instant->toUnixSeconds());
    }

    public function testPlusMonthsWhenMicrosecondsPresentThenPreservesThem(): void
    {
        /** @Given an Instant carrying microsecond precision */
        $instant = Instant::fromString(value: '2026-01-31T12:34:56.789012+00:00');

        /** @When adding one month */
        $shifted = $instant->plusMonths(months: 1);

        /** @Then the microseconds are preserved after the shift and clamp */
        self::assertSame('2026-02-28T12:34:56.789012+00:00', $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('addedYearsDataProvider')]
    public function testPlusYearsWhenLocalTimeHappensTwiceThenOffsetIsKept(
        string $value,
        int $years,
        string $identifier,
        string $expectedIso8601
    ): void {
        /** @Given an Instant whose shifted local time falls in a fall-back overlap */
        $instant = Instant::fromString(value: $value);

        /** @When adding the years re-anchored in the timezone */
        $shifted = $instant->plusYears(years: $years, zone: Timezone::from(identifier: $identifier));

        /** @Then the occurrence on the offset of the original instant is returned */
        self::assertSame($expectedIso8601, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    public function testEqualsWhenOnlyOneInstantWasReadThenStateIsUnchanged(): void
    {
        /** @Given an Instant that is never read */
        $untouched = Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00');

        /** @And another Instant of the same moment */
        $instant = Instant::fromString(value: '2026-02-17T07:30:00.123456-03:00');

        /** @And the second was compared */
        $instant->isBefore(other: $untouched);

        /** @And it was projected into a timezone */
        $instant->toLocalDate(zone: Timezone::from(identifier: 'America/Sao_Paulo'));

        /** @And it was shifted */
        $instant->plusMonths(months: 1);

        /** @When comparing the two by value */
        $areEqual = $instant->equals(other: $untouched);

        /** @Then both are still equal, with the same hash code and the same serialized form */
        self::assertTrue($areEqual);
        self::assertSame($untouched->hashCode(), $instant->hashCode());
        self::assertSame(serialize($untouched), serialize($instant));
    }

    public function testFromDateTimeWhenDateTimeIsMutableThenItIsNotChanged(): void
    {
        /** @Given a mutable date-time in a timezone behind UTC */
        $dateTime = new DateTime('2026-02-17 10:30:00.5', new DateTimeZone('America/Sao_Paulo'));

        /** @When creating an Instant from it */
        Instant::fromDateTime(dateTime: $dateTime);

        /** @Then the date-time is still in its own timezone */
        self::assertSame('2026-02-17 10:30:00.500000 America/Sao_Paulo', $dateTime->format('Y-m-d H:i:s.u e'));
    }

    public function testMinusWhenPositiveDurationThenResultIsBeforeOriginal(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @When subtracting a positive Duration */
        $earlier = $instant->minus(duration: Duration::fromMinutes(minutes: 30));

        /** @Then the result should be before the original */
        self::assertTrue($earlier->isBefore(other: $instant));
        self::assertTrue($instant->isAfter(other: $earlier));
    }

    #[DataProvider('subtractedYearsDataProvider')]
    public function testMinusYearsWhenLocalTimeHappensTwiceThenOffsetIsKept(
        string $value,
        int $years,
        string $identifier,
        string $expectedIso8601
    ): void {
        /** @Given an Instant whose shifted local time falls in a fall-back overlap */
        $instant = Instant::fromString(value: $value);

        /** @When subtracting the years re-anchored in the timezone */
        $shifted = $instant->minusYears(years: $years, zone: Timezone::from(identifier: $identifier));

        /** @Then the occurrence on the offset of the original instant is returned */
        self::assertSame($expectedIso8601, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('addedMonthsDataProvider')]
    public function testPlusMonthsWhenLocalTimeHappensTwiceThenOffsetIsKept(
        string $value,
        int $months,
        string $identifier,
        string $expectedIso8601
    ): void {
        /** @Given an Instant whose shifted local time falls in a fall-back overlap */
        $instant = Instant::fromString(value: $value);

        /** @When adding the months re-anchored in the timezone */
        $shifted = $instant->plusMonths(months: $months, zone: Timezone::from(identifier: $identifier));

        /** @Then the occurrence on the offset of the original instant is returned */
        self::assertSame($expectedIso8601, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    public function testPlusMonthsWhenOffsetChangesThenLocalTimeIsPreserved(): void
    {
        /** @Given an Instant whose local time in New York is 2026-01-15 10:00 on -05:00 */
        $instant = Instant::fromString(value: '2026-01-15T15:00:00.654321+00:00');

        /** @And the New York timezone */
        $zone = Timezone::from(identifier: 'America/New_York');

        /** @When adding six months lands on a local time that happens once, on -04:00 */
        $shifted = $instant->plusMonths(months: 6, zone: $zone);

        /** @Then the local time is still 10:00 */
        self::assertSame('2026-07-15T14:00:00.654321+00:00', $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('unprojectableMomentsDataProvider')]
    public function testToLocalDateWhenDateIsOutOfRangeThenInvalidLocalDate(int $seconds, string $identifier): void
    {
        /** @Given an instant before the first supported date of the timezone */
        $instant = Instant::fromUnixSeconds(seconds: $seconds);

        /** @Then an exception indicating that the projected date is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The projected date falls outside the supported range 0001 to 9999.');

        /** @When projecting it into a calendar date */
        $instant->toLocalDate(zone: Timezone::from(identifier: $identifier));
    }

    #[DataProvider('subtractedMonthsDataProvider')]
    public function testMinusMonthsWhenLocalTimeHappensTwiceThenOffsetIsKept(
        string $value,
        int $months,
        string $identifier,
        string $expectedIso8601
    ): void {
        /** @Given an Instant whose shifted local time falls in a fall-back overlap */
        $instant = Instant::fromString(value: $value);

        /** @When subtracting the months re-anchored in the timezone */
        $shifted = $instant->minusMonths(months: $months, zone: Timezone::from(identifier: $identifier));

        /** @Then the occurrence on the offset of the original instant is returned */
        self::assertSame($expectedIso8601, $shifted->toIso8601(precision: Precision::Microseconds));
    }

    #[DataProvider('unreachableStringsDataProvider')]
    public function testFromStringWhenMomentIsAfterYear9999ThenInvalidInstant(string $value): void
    {
        /** @Given a well-formed string whose moment in UTC falls after the year 9999 */
        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When creating an Instant from the string */
        Instant::fromString(value: $value);
    }

    public function testFromUnixSecondsWhenNegativeThenReturnsDateBeforeEpoch(): void
    {
        /** @When creating an Instant from a negative Unix timestamp representing a date before the epoch */
        $instant = Instant::fromUnixSeconds(seconds: -86400);

        /** @Then the ISO 8601 output should be one day before the epoch */
        self::assertSame('1969-12-31T00:00:00+00:00', $instant->toIso8601());

        /** @And the Unix seconds should round-trip correctly */
        self::assertSame(-86400, $instant->toUnixSeconds());
    }

    public function testPlusYearsWhenArgumentIsIntegerMaxThenInvalidLocalDate(): void
    {
        /** @Given an Instant at a known moment */
        $instant = Instant::fromString(value: '2026-05-15T10:00:00+00:00');

        /** @Then an out-of-range shift is raised instead of an arithmetic overflow */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding the maximum integer number of years re-anchored in UTC */
        $instant->plusYears(years: PHP_INT_MAX);
    }

    public function testMinusMonthsWhenMomentPrecedesYearOneInUtcThenReadsBack(): void
    {
        /** @Given an Instant whose local date in Tokyo is February 1 of the year 0001 */
        $instant = Instant::fromString(value: '0001-01-31T20:00:00+00:00');

        /** @And the Tokyo timezone */
        $tokyo = Timezone::from(identifier: 'Asia/Tokyo');

        /** @When subtracting one month lands on the local January 1 of the year 0001 */
        $shifted = $instant->minusMonths(months: 1, zone: $tokyo);

        /** @Then the moment in the last day of the year 0000 in UTC reads back */
        self::assertSame('0000-12-31T20:00:00+00:00', $shifted->toIso8601());
    }

    public function testMinusWhenDurationSpansMillenniaThenUnixSecondsAreExact(): void
    {
        /** @Given an Instant at the epoch with microseconds */
        $instant = Instant::fromString(value: '1970-01-01T00:00:00.123456+00:00');

        /** @When subtracting a Duration of millions of years */
        $shifted = $instant->minus(duration: Duration::fromSeconds(seconds: 99999999999999));

        /** @Then the shift is exact, and the microseconds are preserved */
        self::assertSame(-99999999999999, $shifted->toUnixSeconds());
        self::assertSame('123456', $shifted->toDateTimeImmutable()->format('u'));
    }

    public function testMinusYearsWhenArgumentIsIntegerMinThenInvalidLocalDate(): void
    {
        /** @Given an Instant */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting the lowest integer of years */
        $instant->minusYears(years: PHP_INT_MIN);
    }

    public function testToIso8601WhenFromValidStringThenHasNoFractionalSeconds(): void
    {
        /** @Given an Instant created from any valid input */
        $instant = Instant::fromString(value: '2026-06-15T23:59:59+00:00');

        /** @When formatting as ISO 8601 */
        $iso = $instant->toIso8601();

        /** @Then the output should match YYYY-MM-DDTHH:MM:SS+00:00 without fractions */
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $iso);
    }

    public function testFromDateTimeWhenMomentIsAfterYear9999ThenInvalidInstant(): void
    {
        /** @Given a native date-time in the year 10000 */
        $dateTime = new DateTimeImmutable('2026-01-01T00:00:00Z')->setDate(10000, 1, 1);

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage('The moment is outside the supported range');

        /** @When creating an Instant from it */
        Instant::fromDateTime(dateTime: $dateTime);
    }

    #[DataProvider('longFractionsDataProvider')]
    public function testFromStringWhenFractionExceedsSixDigitsThenItIsTruncated(
        string $value,
        string $expectedIso8601
    ): void {
        /** @Given a date-time string whose fraction has more than six digits */
        /** @When creating an Instant from the string */
        $instant = Instant::fromString(value: $value);

        /** @Then the digits after the sixth are discarded instead of rounded */
        self::assertSame($expectedIso8601, $instant->toIso8601(precision: Precision::Microseconds));
    }

    public function testMinusMonthsWhenArgumentIsIntegerMinThenInvalidLocalDate(): void
    {
        /** @Given an Instant */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting the lowest integer of months */
        $instant->minusMonths(months: PHP_INT_MIN);
    }

    public function testPlusYearsWhenLocalTimeFallsInDstGapThenTimeMovesForward(): void
    {
        /** @Given an Instant whose local time in New York is 2026-03-14 02:30 on -04:00 */
        $instant = Instant::fromString(value: '2026-03-14T06:30:00+00:00');

        /** @And the New York timezone */
        $zone = Timezone::from(identifier: 'America/New_York');

        /** @When adding one year lands on the non-existent local 2027-03-14 02:30 */
        $shifted = $instant->plusYears(years: 1, zone: $zone);

        /** @Then the local time moves forward to 03:30 -04:00, which is 07:30 UTC */
        self::assertSame('2027-03-14T07:30:00+00:00', $shifted->toIso8601());
    }

    public function testToDateTimeImmutableWhenFromUnixSecondsThenTimezoneIsUtc(): void
    {
        /** @Given an Instant created from Unix seconds */
        $instant = Instant::fromUnixSeconds(seconds: 1771324200);

        /** @When converting to DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the timezone should be UTC */
        self::assertSame('UTC', $dateTime->getTimezone()->getName());
    }

    #[DataProvider('precisionDataProvider')]
    public function testToIso8601WhenPrecisionProvidedThenMatchesExpectedString(
        string $value,
        Precision $precision,
        string $expectedIso8601
    ): void {
        /** @Given an Instant created from the string */
        $instant = Instant::fromString(value: $value);

        /** @When formatting with the given precision */
        $iso = $instant->toIso8601(precision: $precision);

        /** @Then the output should match the expected ISO 8601 string */
        self::assertSame($expectedIso8601, $iso);
    }

    #[DataProvider('earlyYearsDataProvider')]
    public function testToUnixSecondsWhenYearHasLeadingZerosThenSecondsAreExact(string $value, int $seconds): void
    {
        /** @Given a moment in one of the first years, which PHP could read as an abbreviated year */
        $instant = Instant::fromString(value: $value);

        /** @When converting to Unix seconds */
        $unixSeconds = $instant->toUnixSeconds();

        /** @Then the year is read as written */
        self::assertSame($seconds, $unixSeconds);
    }

    public function testDurationUntilWhenDistanceIsTheLongestThenSecondsAreExact(): void
    {
        /** @Given the earliest supported instant */
        $earliest = Instant::fromUnixSeconds(seconds: PHP_INT_MIN);

        /** @And the last second before the Unix epoch */
        $beforeEpoch = Instant::fromUnixSeconds(seconds: -1);

        /** @When measuring the distance between them */
        $duration = $beforeEpoch->durationUntil(other: $earliest);

        /** @Then the distance is the highest integer */
        self::assertSame(PHP_INT_MAX, $duration->toSeconds());
    }

    public function testNowWhenSurroundedByNativeReadingsThenMicrosecondsAreKept(): void
    {
        /** @Given a native reading of the clock before creating the Instant */
        $before = new DateTimeImmutable();

        /** @When creating an Instant from now */
        $instant = Instant::now();

        /** @And a native reading of the clock after it */
        $after = new DateTimeImmutable();

        /** @Then the Instant should be between the two readings to the microsecond */
        self::assertGreaterThanOrEqual($before, $instant->toDateTimeImmutable());
        self::assertLessThanOrEqual($after, $instant->toDateTimeImmutable());
    }

    public function testNowWhenSurroundedByTimeReadingsThenUnixSecondsIsInWindow(): void
    {
        /** @Given the current Unix timestamp before creating the Instant */
        $before = time();

        /** @When creating an Instant from now */
        $instant = Instant::now();

        /** @And capturing the Unix timestamp after */
        $after = time();

        /** @Then the Instant's Unix seconds should be within the before/after window */
        self::assertGreaterThanOrEqual($before, $instant->toUnixSeconds());
        self::assertLessThanOrEqual($after, $instant->toUnixSeconds());
    }

    public function testPlusWhenFollowedByMinusOfSameDurationThenReturnsOriginal(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a Duration of 45 minutes */
        $duration = Duration::fromMinutes(minutes: 45);

        /** @When adding and then subtracting the same Duration */
        $shifted = $instant->plus(duration: $duration)->minus(duration: $duration);

        /** @Then the result should be the original time */
        self::assertSame($instant->toIso8601(), $shifted->toIso8601());
        self::assertSame($instant->toUnixSeconds(), $shifted->toUnixSeconds());
    }

    public function testPlusWhenOriginIsEarliestTimestampThenUnixSecondsAreExact(): void
    {
        /** @Given an Instant at the earliest timestamp an integer holds */
        $instant = Instant::fromUnixSeconds(seconds: PHP_INT_MIN);

        /** @When adding the longest Duration */
        $shifted = $instant->plus(duration: Duration::fromSeconds(seconds: PHP_INT_MAX));

        /** @Then the shift is exact */
        self::assertSame(-1, $shifted->toUnixSeconds());
    }

    public function testComparisonsWhenSameMomentFromDifferentOriginsThenAllAgree(): void
    {
        /** @Given an Instant from a string with offset */
        $fromString = Instant::fromString(value: '2026-02-17T13:30:00-03:00');

        /** @And an Instant from the equivalent Unix seconds */
        $fromUnix = Instant::fromUnixSeconds(seconds: $fromString->toUnixSeconds());

        /** @When checking whether the string-built instant is before the Unix-built one */
        $isBefore = $fromString->isBefore(other: $fromUnix);

        /** @Then both should be equal by all comparison methods */
        self::assertFalse($isBefore);
        self::assertFalse($fromString->isAfter(other: $fromUnix));
        self::assertTrue($fromString->isBeforeOrEqual(other: $fromUnix));
        self::assertTrue($fromString->isAfterOrEqual(other: $fromUnix));
    }

    public function testDurationUntilWhenInstantsDifferThenReturnsAbsoluteDistance(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant 30 minutes apart */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When measuring the duration between them */
        $duration = $earlier->durationUntil(other: $later);

        /** @Then the duration should be 1800 seconds regardless of direction */
        self::assertSame(1800, $duration->toSeconds());
        self::assertSame(1800, $later->durationUntil(other: $earlier)->toSeconds());
    }

    #[DataProvider('unreachableUnixSecondsDataProvider')]
    public function testFromUnixSecondsWhenMomentIsAfterYear9999ThenInvalidInstant(int $seconds): void
    {
        /** @Given a Unix timestamp that falls after the year 9999 */
        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When creating an Instant from the timestamp */
        Instant::fromUnixSeconds(seconds: $seconds);
    }

    public function testMinusWhenMomentPrecedesEarliestTimestampThenInvalidInstant(): void
    {
        /** @Given an Instant two seconds before the epoch */
        $instant = Instant::fromUnixSeconds(seconds: -2);

        /** @And the longest Duration */
        $duration = Duration::fromSeconds(seconds: PHP_INT_MAX);

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When subtracting the duration */
        $instant->minus(duration: $duration);
    }

    public function testPlusMonthsWhenResultExceedsMaximumYearThenInvalidLocalDate(): void
    {
        /** @Given an Instant in the last month of the maximum supported year */
        $instant = Instant::fromString(value: '9999-12-01T10:00:00+00:00');

        /** @Then an exception indicating an out-of-range shift should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding one month crosses above the maximum year */
        $instant->plusMonths(months: 1);
    }

    #[DataProvider('orderedMomentsDataProvider')]
    public function testComparisonsWhenMomentsAreOrderedThenOrderFollowsTheTimeline(
        Instant $earlier,
        Instant $later
    ): void {
        /** @Given two instants whose order on the timeline is known */
        /** @When checking whether the earlier instant is before the later */
        $isBefore = $earlier->isBefore(other: $later);

        /** @Then the earlier precedes the later by every comparison */
        self::assertTrue($isBefore);
        self::assertFalse($earlier->isAfter(other: $later));
        self::assertTrue($earlier->isBeforeOrEqual(other: $later));
        self::assertFalse($earlier->isAfterOrEqual(other: $later));

        /** @And the later follows the earlier by every comparison */
        self::assertFalse($later->isBefore(other: $earlier));
        self::assertTrue($later->isAfter(other: $earlier));
        self::assertFalse($later->isBeforeOrEqual(other: $earlier));
        self::assertTrue($later->isAfterOrEqual(other: $earlier));
    }

    public function testDurationUntilWhenAcrossDayBoundaryThenReturnsCorrectSeconds(): void
    {
        /** @Given an Instant before midnight */
        $before = Instant::fromString(value: '2026-02-17T23:00:00+00:00');

        /** @And an Instant after midnight */
        $after = Instant::fromString(value: '2026-02-18T01:00:00+00:00');

        /** @When measuring the duration between them */
        $duration = $before->durationUntil(other: $after);

        /** @Then the duration should be 7200 seconds (2 hours) */
        self::assertSame(7200, $duration->toSeconds());
    }

    public function testDurationUntilWhenDistanceExceedsAnIntegerThenInvalidSeconds(): void
    {
        /** @Given the earliest supported instant */
        $earliest = Instant::fromUnixSeconds(seconds: PHP_INT_MIN);

        /** @And the Unix epoch */
        $epoch = Instant::fromUnixSeconds(seconds: 0);

        /** @Then an exception indicating that the distance does not fit an integer should be thrown */
        $this->expectException(InvalidSeconds::class);
        $this->expectExceptionMessage('The total exceeds the highest number of seconds an integer holds.');

        /** @When measuring the distance between them */
        $earliest->durationUntil(other: $epoch);
    }

    public function testFromStringWhenIso8601WithFractionalSecondsThenTimezoneIsUtc(): void
    {
        /** @Given an ISO 8601 string with microseconds and a UTC offset */
        $instant = Instant::fromString(value: '2026-05-23T12:55:10.272097+00:00');

        /** @When converting to DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the timezone should be UTC */
        self::assertSame('UTC', $dateTime->getTimezone()->getName());
    }

    #[DataProvider('unprintableStringsDataProvider')]
    public function testFromStringWhenTextHasUnprintableBytesThenMessageEscapesThem(
        string $value,
        string $expectedText
    ): void {
        /** @Given a string that is not a date-time and has bytes that a log must not receive */
        /** @Then the message of the exception should carry them escaped */
        $this->expectException(InvalidInstant::class);
        $template = 'The value <%s> could not be decoded into a valid instant.';
        $this->expectExceptionMessage(sprintf($template, $expectedText));

        /** @When trying to create an Instant from the string */
        Instant::fromString(value: $value);
    }

    #[DataProvider('validDatabaseStringsDataProvider')]
    public function testFromStringWhenValidDatabaseFormatThenMatchesExpectedIso8601(
        string $value,
        string $expectedIso8601
    ): void {
        /** @When creating an Instant from the database string */
        $instant = Instant::fromString(value: $value);

        /** @Then the ISO 8601 representation should match the expected UTC value */
        self::assertSame($expectedIso8601, $instant->toIso8601());
    }

    #[DataProvider('validStringsDataProvider')]
    public function testFromStringWhenValidThenMatchesExpectedIso8601AndUnixSeconds(
        string $value,
        string $expectedIso8601,
        int $expectedUnixSeconds
    ): void {
        /** @When creating an Instant from the string */
        $instant = Instant::fromString(value: $value);

        /** @Then the ISO 8601 representation should match the expected UTC value */
        self::assertSame($expectedIso8601, $instant->toIso8601());

        /** @And the Unix seconds should match the expected timestamp */
        self::assertSame($expectedUnixSeconds, $instant->toUnixSeconds());
    }

    public function testPlusMonthsWhenGapAlsoChangesTheStandardTimeThenMovesForward(): void
    {
        /** @Given an instant whose local time in Winamac is 2007-02-11 03:30 */
        $instant = Instant::fromString(value: '2007-02-11T09:30:00Z');

        /** @And the zone of Winamac, which skips from 02:00 to 04:00 on 2007-03-11 */
        $zone = Timezone::from(identifier: 'America/Indiana/Winamac');

        /** @When adding one month lands on the time 03:30, which does not exist on that day */
        $shifted = $instant->plusMonths(months: 1, zone: $zone);

        /** @Then the time moves forward by the two hours of the gap */
        self::assertSame('2007-03-11T09:30:00+00:00', $shifted->toIso8601());
    }

    public function testIsBeforeAndIsAfterWhenInstantsDifferThenAreMutuallyExclusive(): void
    {
        /** @Given an earlier Instant */
        $earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a later Instant */
        $later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When checking whether the earlier instant is before the later */
        $isBefore = $earlier->isBefore(other: $later);

        /** @Then isBefore and isAfter should be mutually exclusive */
        self::assertTrue($isBefore);
        self::assertFalse($earlier->isAfter(other: $later));
        self::assertTrue($later->isAfter(other: $earlier));
        self::assertFalse($later->isBefore(other: $earlier));
    }

    public function testPlusYearsWhenNoOccurrenceKeepsTheOffsetThenEarlierIsReturned(): void
    {
        /** @Given an Instant in Moscow on +02:00 */
        $instant = Instant::fromString(value: '1991-10-25T23:30:00+00:00');

        /** @And the Moscow timezone */
        $zone = Timezone::from(identifier: 'Europe/Moscow');

        /** @When adding twenty-three years lands on 01:30, which happens on +04:00 and then on +03:00 */
        $shifted = $instant->plusYears(years: 23, zone: $zone);

        /** @Then the earlier of the two occurrences is returned */
        self::assertSame('2014-10-25T21:30:00+00:00', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenNoOccurrenceKeepsTheOffsetThenEarlierIsReturned(): void
    {
        /** @Given an Instant in London on the double summer time of +02:00 */
        $instant = Instant::fromString(value: '1945-06-07T00:30:00+00:00');

        /** @And the London timezone */
        $zone = Timezone::from(identifier: 'Europe/London');

        /** @When adding four months lands on 02:30, which happens on +01:00 and then on +00:00 */
        $shifted = $instant->plusMonths(months: 4, zone: $zone);

        /** @Then the earlier of the two occurrences is returned */
        self::assertSame('1945-10-07T01:30:00+00:00', $shifted->toIso8601());
    }

    public function testDurationUntilWhenSameMomentFromDifferentOriginsThenReturnsZero(): void
    {
        /** @Given an Instant from a string with offset */
        $fromString = Instant::fromString(value: '2026-02-17T13:30:00-03:00');

        /** @And an Instant from the equivalent Unix seconds */
        $fromUnix = Instant::fromUnixSeconds(seconds: $fromString->toUnixSeconds());

        /** @When measuring the duration between them */
        $duration = $fromString->durationUntil(other: $fromUnix);

        /** @Then the duration between them should be zero */
        self::assertTrue($duration->isZero());
    }

    public function testMinusMonthsWhenNoOccurrenceKeepsTheOffsetThenEarlierIsReturned(): void
    {
        /** @Given an Instant in London on the double summer time of +02:00 */
        $instant = Instant::fromString(value: '1941-06-19T00:30:00+00:00');

        /** @And the London timezone */
        $zone = Timezone::from(identifier: 'Europe/London');

        /** @When subtracting nineteen months lands on 02:30, which happens on +01:00 and then on +00:00 */
        $shifted = $instant->minusMonths(months: 19, zone: $zone);

        /** @Then the earlier of the two occurrences is returned */
        self::assertSame('1939-11-19T01:30:00+00:00', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenTargetLocalTimeFallsInDstGapThenTimeMovesForward(): void
    {
        /** @Given an Instant whose local time in New York is 2026-02-08 02:30 */
        $instant = Instant::fromString(value: '2026-02-08T07:30:00+00:00');

        /** @And the America/New_York timezone */
        $zone = Timezone::from(identifier: 'America/New_York');

        /** @When adding one month lands on the non-existent local 2026-03-08 02:30 spring-forward gap */
        $shifted = $instant->plusMonths(months: 1, zone: $zone);

        /** @Then the local time moves forward to 03:30 -04:00, which is 07:30 UTC */
        self::assertSame('2026-03-08T07:30:00+00:00', $shifted->toIso8601());
    }

    #[DataProvider('fractionalDistancesDataProvider')]
    public function testDurationUntilWhenFractionsDifferThenUnfinishedSecondIsDiscarded(
        string $from,
        string $to,
        int $expectedSeconds
    ): void {
        /** @Given a starting instant */
        $start = Instant::fromString(value: $from);

        /** @And an ending instant */
        $end = Instant::fromString(value: $to);

        /** @When measuring the distance between them */
        $duration = $start->durationUntil(other: $end);

        /** @Then only the seconds that elapsed in full are counted, whatever the direction */
        self::assertSame($expectedSeconds, $duration->toSeconds());
        self::assertSame($expectedSeconds, $end->durationUntil(other: $start)->toSeconds());
    }

    public function testDurationUntilWhenInstantShiftedByDurationThenEqualsThatDuration(): void
    {
        /** @Given an Instant at a known time */
        $instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        /** @And a Duration of 90 minutes */
        $duration = Duration::fromMinutes(minutes: 90);

        /** @And the Instant shifted forward by the Duration */
        $shifted = $instant->plus(duration: $duration);

        /** @When measuring the duration until the shifted Instant */
        $measured = $instant->durationUntil(other: $shifted);

        /** @Then the durationUntil should equal the original Duration */
        self::assertSame($duration->toSeconds(), $measured->toSeconds());
    }

    public function testFromStringWhenEquivalentToFromUnixSecondsThenProducesSameResult(): void
    {
        /** @Given an Instant created from a string */
        $fromString = Instant::fromString(value: '2026-02-17T00:00:00+00:00');

        /** @And an Instant created from the equivalent Unix seconds */
        $fromUnix = Instant::fromUnixSeconds(seconds: $fromString->toUnixSeconds());

        /** @Then both should produce the same ISO 8601 output */
        self::assertSame($fromString->toIso8601(), $fromUnix->toIso8601());

        /** @And both should produce the same Unix seconds */
        self::assertSame($fromString->toUnixSeconds(), $fromUnix->toUnixSeconds());
    }

    #[DataProvider('unixSecondsDataProvider')]
    public function testFromUnixSecondsWhenValidThenMatchesExpectedIso8601AndRoundTrips(
        int $seconds,
        string $expectedIso8601
    ): void {
        /** @When creating an Instant from Unix seconds */
        $instant = Instant::fromUnixSeconds(seconds: $seconds);

        /** @Then the ISO 8601 representation should match the expected UTC value */
        self::assertSame($expectedIso8601, $instant->toIso8601());

        /** @And the Unix seconds should round-trip correctly */
        self::assertSame($seconds, $instant->toUnixSeconds());
    }

    public function testToDateTimeImmutableWhenFromStringThenSupportsMicrosecondPrecision(): void
    {
        /** @Given an Instant created from a valid string */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @When accessing the underlying DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the format should support microsecond precision */
        $formatted = $dateTime->format('Y-m-d\TH:i:s.u');
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}$/', $formatted);
    }

    public function testFromStringWhenOffsetCrossesDayBoundaryThenReflectsPreviousDayInUtc(): void
    {
        /** @When creating an Instant from a string where the UTC conversion crosses a day boundary */
        $instant = Instant::fromString(value: '2026-02-18T01:00:00+03:00');

        /** @Then the ISO 8601 output should reflect the previous day in UTC */
        self::assertSame('2026-02-17T22:00:00+00:00', $instant->toIso8601());
    }

    public function testToIso8601WhenUnixSecondsWithMicrosecondsPrecisionThenSixZeroDigits(): void
    {
        /** @Given an Instant created from Unix seconds (no sub-second precision) */
        $instant = Instant::fromUnixSeconds(seconds: 1771324200);

        /** @When formatting with microsecond precision */
        $iso = $instant->toIso8601(precision: Precision::Microseconds);

        /** @Then the output should contain six zero fractional digits */
        self::assertSame('2026-02-17T10:30:00.000000+00:00', $iso);
    }

    public function testFromStringWhenIso8601WithFractionalSecondsThenPreservesMicroseconds(): void
    {
        /** @Given an ISO 8601 string with full microsecond precision */
        $instant = Instant::fromString(value: '2026-05-23T12:55:10.272097+00:00');

        /** @When accessing the underlying DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the microseconds should be preserved */
        self::assertSame('272097', $dateTime->format('u'));
    }

    public function testPlusYearsWhenLocalDateFitsButMomentIsAfterYear9999ThenInvalidInstant(): void
    {
        /** @Given an Instant whose local time in New York is late on December 31 */
        $instant = Instant::fromString(value: '9999-01-01T03:00:00+00:00');

        /** @And the New York timezone */
        $newYork = Timezone::from(identifier: 'America/New_York');

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When adding one year lands on the local December 31 of 9999, which is already 10000 in UTC */
        $instant->plusYears(years: 1, zone: $newYork);
    }

    public function testToIso8601WhenUnixSecondsWithMillisecondsPrecisionThenThreeZeroDigits(): void
    {
        /** @Given an Instant created from Unix seconds (no sub-second precision) */
        $instant = Instant::fromUnixSeconds(seconds: 1771324200);

        /** @When formatting with millisecond precision */
        $iso = $instant->toIso8601(precision: Precision::Milliseconds);

        /** @Then the output should contain three zero fractional digits */
        self::assertSame('2026-02-17T10:30:00.000+00:00', $iso);
    }

    public function testFromStringWhenDatabaseFormatWithMicrosecondsThenPreservesMicroseconds(): void
    {
        /** @Given a database date-time string with microsecond precision */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

        /** @When accessing the underlying DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the microseconds should be preserved */
        self::assertSame('106011', $dateTime->format('u'));
    }

    public function testPlusMonthsWhenLocalDateFitsButMomentIsAfterYear9999ThenInvalidInstant(): void
    {
        /** @Given an Instant whose local time in New York is late on October 31 */
        $instant = Instant::fromString(value: '9999-11-01T03:00:00+00:00');

        /** @And the New York timezone */
        $newYork = Timezone::from(identifier: 'America/New_York');

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);
        $this->expectExceptionMessage(
            'The moment is outside the supported range, from the earliest Unix timestamp to the year 9999.'
        );

        /** @When adding two months lands on the local December 31 of 9999, which is already 10000 in UTC */
        $instant->plusMonths(months: 2, zone: $newYork);
    }

    public function testFromStringWhenDatabaseFormatWithoutMicrosecondsThenMicrosecondsAreZero(): void
    {
        /** @Given a database date-time string without microseconds */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21');

        /** @When accessing the underlying DateTimeImmutable */
        $dateTime = $instant->toDateTimeImmutable();

        /** @Then the microseconds should be zero */
        self::assertSame('000000', $dateTime->format('u'));
    }

    public function testFromStringWhenIso8601WithFractionalSecondsAndOffsetThenNormalizesToUtc(): void
    {
        /** @Given an ISO 8601 string with microseconds and a non-UTC offset */
        $instant = Instant::fromString(value: '2026-02-17T13:30:00.500000-03:00');

        /** @When formatting as ISO 8601 */
        $iso = $instant->toIso8601();

        /** @Then the output should be normalized to UTC without fractions */
        self::assertSame('2026-02-17T16:30:00+00:00', $iso);
    }

    public function testToIso8601WhenDatabaseInputWithMicrosecondsPrecisionThenIncludesSixDigits(): void
    {
        /** @Given an Instant created from a database string with known microseconds */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

        /** @When formatting with microsecond precision */
        $iso = $instant->toIso8601(precision: Precision::Microseconds);

        /** @Then the output should include all six fractional digits */
        self::assertSame('2026-02-17T08:27:21.106011+00:00', $iso);
    }

    public function testToIso8601WhenIso8601InputWithMicrosecondsPrecisionThenRoundTripsFraction(): void
    {
        /** @Given an Instant parsed from an ISO 8601 string with microseconds */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00');

        /** @When formatting with microsecond precision */
        $iso = $instant->toIso8601(precision: Precision::Microseconds);

        /** @Then the output should be byte-identical to the original fractional string */
        self::assertSame('2026-02-17T10:30:00.123456+00:00', $iso);
    }

    public function testToIso8601WhenDatabaseInputWithMillisecondsPrecisionThenIncludesThreeDigits(): void
    {
        /** @Given an Instant created from a database string with known microseconds */
        $instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

        /** @When formatting with millisecond precision */
        $iso = $instant->toIso8601(precision: Precision::Milliseconds);

        /** @Then the output should include exactly three fractional digits */
        self::assertSame('2026-02-17T08:27:21.106+00:00', $iso);
    }

    public function testToIso8601WhenIso8601InputWithMillisecondsPrecisionThenTruncatesToThreeDigits(): void
    {
        /** @Given an Instant parsed from an ISO 8601 string with microseconds */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00');

        /** @When formatting with millisecond precision */
        $iso = $instant->toIso8601(precision: Precision::Milliseconds);

        /** @Then the output should truncate to three fractional digits */
        self::assertSame('2026-02-17T10:30:00.123+00:00', $iso);
    }

    public static function precisionDataProvider(): array
    {
        return [
            'Seconds precision, no fractions emitted'                 => [
                'value'           => '2026-02-17 08:27:21.106011',
                'precision'       => Precision::Seconds,
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Microseconds precision, six-digit fraction'              => [
                'value'           => '2026-02-17 08:27:21.106011',
                'precision'       => Precision::Microseconds,
                'expectedIso8601' => '2026-02-17T08:27:21.106011+00:00'
            ],
            'Milliseconds precision, three-digit fraction'            => [
                'value'           => '2026-02-17 08:27:21.106011',
                'precision'       => Precision::Milliseconds,
                'expectedIso8601' => '2026-02-17T08:27:21.106+00:00'
            ],
            'Microseconds precision, three-digit input zero-padded'   => [
                'value'           => '2026-02-17T10:30:00.272+00:00',
                'precision'       => Precision::Microseconds,
                'expectedIso8601' => '2026-02-17T10:30:00.272000+00:00'
            ],
            'Milliseconds precision, three-digit input round-trips'   => [
                'value'           => '2026-02-17T10:30:00.272+00:00',
                'precision'       => Precision::Milliseconds,
                'expectedIso8601' => '2026-02-17T10:30:00.272+00:00'
            ],
            'Seconds precision strips fractions from ISO 8601 input'  => [
                'value'           => '2026-02-17T10:30:00.123456+00:00',
                'precision'       => Precision::Seconds,
                'expectedIso8601' => '2026-02-17T10:30:00+00:00'
            ]
        ];
    }

    public static function addedYearsDataProvider(): array
    {
        return [
            'Sydney, later occurrence'   => [
                'value'           => '2023-04-03T16:33:00.123456+00:00',
                'years'           => 4,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T16:33:00.123456+00:00'
            ],
            'New York, later occurrence' => [
                'value'           => '2026-11-07T06:33:00.123456+00:00',
                'years'           => 1,
                'identifier'      => 'America/New_York',
                'expectedIso8601' => '2027-11-07T06:33:00.123456+00:00'
            ],
            'Sydney, earlier occurrence' => [
                'value'           => '2026-04-03T15:33:00.123456+00:00',
                'years'           => 1,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T15:33:00.123456+00:00'
            ]
        ];
    }

    public static function earlyYearsDataProvider(): array
    {
        return [
            'Year 0000' => ['value' => '0000-01-01T00:00:00+00:00', 'seconds' => -62167219200],
            'Year 0069' => ['value' => '0069-01-01T12:15:23+00:00', 'seconds' => -59989635877],
            'Year 0070' => ['value' => '0070-01-02T00:12:03+00:00', 'seconds' => -59958056877],
            'Year 0100' => ['value' => '0100-01-01T00:00:00+00:00', 'seconds' => -59011459200],
            'Year 0101' => ['value' => '0101-01-01T00:00:00+00:00', 'seconds' => -58979923200]
        ];
    }

    public static function wallClocksDataProvider(): array
    {
        return [
            'UTC'                                           => [
                'value'             => '2026-02-17T14:30:00+00:00',
                'identifier'        => 'UTC',
                'expectedTimeOfDay' => '14:30'
            ],
            'Half-hour offset'                              => [
                'value'             => '2026-02-17T10:15:00+00:00',
                'identifier'        => 'Asia/Kolkata',
                'expectedTimeOfDay' => '15:45'
            ],
            'Seconds are discarded'                         => [
                'value'             => '2026-02-17T10:15:59.999999+00:00',
                'identifier'        => 'UTC',
                'expectedTimeOfDay' => '10:15'
            ],
            'Zone already on the next day'                  => [
                'value'             => '2026-02-17T20:30:00+00:00',
                'identifier'        => 'Asia/Tokyo',
                'expectedTimeOfDay' => '05:30'
            ],
            'Zone still on the previous day'                => [
                'value'             => '2026-02-17T01:30:00+00:00',
                'identifier'        => 'America/Sao_Paulo',
                'expectedTimeOfDay' => '22:30'
            ],
            'Last minute before the spring-forward gap'     => [
                'value'             => '2026-03-08T06:59:00+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '01:59'
            ],
            'First minute after the spring-forward gap'     => [
                'value'             => '2026-03-08T07:00:00+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '03:00'
            ],
            'First occurrence of the repeated hour'         => [
                'value'             => '2026-11-01T05:30:00+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '01:30'
            ],
            'Second occurrence of the repeated hour'        => [
                'value'             => '2026-11-01T06:30:00+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '01:30'
            ],
            'First hour after the repeated one'             => [
                'value'             => '2026-11-01T07:00:00+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '02:00'
            ],
            'Zone on the previous day before 1970'          => [
                'value'             => '1969-12-31T00:00:30+00:00',
                'identifier'        => 'America/New_York',
                'expectedTimeOfDay' => '19:00'
            ],
            'Zone already on the first day after the range' => [
                'value'             => '9999-12-31T23:30:00+00:00',
                'identifier'        => 'Asia/Tokyo',
                'expectedTimeOfDay' => '08:30'
            ]
        ];
    }

    public static function addedMonthsDataProvider(): array
    {
        return [
            'Berlin, later occurrence'      => [
                'value'           => '2027-01-31T01:33:00.123456+00:00',
                'months'          => 9,
                'identifier'      => 'Europe/Berlin',
                'expectedIso8601' => '2027-10-31T01:33:00.123456+00:00'
            ],
            'London, later occurrence'      => [
                'value'           => '2027-01-31T01:33:00.123456+00:00',
                'months'          => 9,
                'identifier'      => 'Europe/London',
                'expectedIso8601' => '2027-10-31T01:33:00.123456+00:00'
            ],
            'Sydney, later occurrence'      => [
                'value'           => '2026-07-03T16:33:00.123456+00:00',
                'months'          => 9,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T16:33:00.123456+00:00'
            ],
            'Berlin, earlier occurrence'    => [
                'value'           => '2027-08-31T00:33:00.123456+00:00',
                'months'          => 2,
                'identifier'      => 'Europe/Berlin',
                'expectedIso8601' => '2027-10-31T00:33:00.123456+00:00'
            ],
            'London, earlier occurrence'    => [
                'value'           => '2027-08-31T00:33:00.123456+00:00',
                'months'          => 2,
                'identifier'      => 'Europe/London',
                'expectedIso8601' => '2027-10-31T00:33:00.123456+00:00'
            ],
            'New York, later occurrence'    => [
                'value'           => '2027-01-07T06:33:00.123456+00:00',
                'months'          => 10,
                'identifier'      => 'America/New_York',
                'expectedIso8601' => '2027-11-07T06:33:00.123456+00:00'
            ],
            'Sydney, earlier occurrence'    => [
                'value'           => '2027-01-03T15:33:00.123456+00:00',
                'months'          => 3,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T15:33:00.123456+00:00'
            ],
            'Lord Howe, later occurrence'   => [
                'value'           => '2026-07-03T15:15:00.123456+00:00',
                'months'          => 9,
                'identifier'      => 'Australia/Lord_Howe',
                'expectedIso8601' => '2027-04-03T15:15:00.123456+00:00'
            ],
            'New York, earlier occurrence'  => [
                'value'           => '2027-10-07T05:33:00.123456+00:00',
                'months'          => 1,
                'identifier'      => 'America/New_York',
                'expectedIso8601' => '2027-11-07T05:33:00.123456+00:00'
            ],
            'Lord Howe, earlier occurrence' => [
                'value'           => '2027-01-03T14:45:00.123456+00:00',
                'months'          => 3,
                'identifier'      => 'Australia/Lord_Howe',
                'expectedIso8601' => '2027-04-03T14:45:00.123456+00:00'
            ]
        ];
    }

    public static function unixSecondsDataProvider(): array
    {
        return [
            'Epoch'                  => [
                'seconds'         => 0,
                'expectedIso8601' => '1970-01-01T00:00:00+00:00'
            ],
            'Year 2000 midnight'     => [
                'seconds'         => 946684800,
                'expectedIso8601' => '2000-01-01T00:00:00+00:00'
            ],
            'One day after epoch'    => [
                'seconds'         => 86400,
                'expectedIso8601' => '1970-01-02T00:00:00+00:00'
            ],
            'One day before epoch'   => [
                'seconds'         => -86400,
                'expectedIso8601' => '1969-12-31T00:00:00+00:00'
            ],
            'Year 2026 reference'    => [
                'seconds'         => 1771324200,
                'expectedIso8601' => '2026-02-17T10:30:00+00:00'
            ],
            'Large future timestamp' => [
                'seconds'         => 2147483647,
                'expectedIso8601' => '2038-01-19T03:14:07+00:00'
            ]
        ];
    }

    public static function validStringsDataProvider(): array
    {
        return [
            'UTC offset'                        => [
                'value'               => '2026-02-17T10:30:00+00:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Midnight UTC'                      => [
                'value'               => '2026-01-01T00:00:00+00:00',
                'expectedIso8601'     => '2026-01-01T00:00:00+00:00',
                'expectedUnixSeconds' => 1767225600
            ],
            'End of day UTC'                    => [
                'value'               => '2026-02-17T23:59:59+00:00',
                'expectedIso8601'     => '2026-02-17T23:59:59+00:00',
                'expectedUnixSeconds' => 1771372799
            ],
            'Positive offset +05:30'            => [
                'value'               => '2026-02-17T16:00:00+05:30',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Negative offset -03:00'            => [
                'value'               => '2026-02-17T07:30:00-03:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Negative offset -05:00'            => [
                'value'               => '2026-02-17T05:30:00-05:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Positive offset +09:00'            => [
                'value'               => '2026-02-17T19:30:00+09:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Negative offset -09:30'            => [
                'value'               => '2026-02-17T01:00:00-09:30',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'UTC offset with microseconds'      => [
                'value'               => '2026-02-17T10:30:00.123456+00:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'UTC offset with short fraction'    => [
                'value'               => '2026-02-17T10:30:00.272+00:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Positive offset with microseconds' => [
                'value'               => '2026-02-17T16:00:00.500000+05:30',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Zulu designator'                   => [
                'value'               => '2026-02-17T10:30:00Z',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Zulu designator at midnight'       => [
                'value'               => '2026-01-01T00:00:00Z',
                'expectedIso8601'     => '2026-01-01T00:00:00+00:00',
                'expectedUnixSeconds' => 1767225600
            ],
            'Zulu with microseconds'            => [
                'value'               => '2026-02-17T10:30:00.123456Z',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Zulu with short fraction'          => [
                'value'               => '2026-02-17T10:30:00.272Z',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Lowercase zulu designator'         => [
                'value'               => '2026-02-17T10:30:00z',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Lowercase time separator'          => [
                'value'               => '2026-02-17t10:30:00.272z',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Lowercase separator and offset'    => [
                'value'               => '2026-02-17t07:30:00-03:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ],
            'Unknown local offset -00:00'       => [
                'value'               => '2026-02-17T10:30:00-00:00',
                'expectedIso8601'     => '2026-02-17T10:30:00+00:00',
                'expectedUnixSeconds' => 1771324200
            ]
        ];
    }

    public static function longFractionsDataProvider(): array
    {
        return [
            'Seven digits, zulu'       => [
                'value'           => '2026-02-17T10:30:00.1234567Z',
                'expectedIso8601' => '2026-02-17T10:30:00.123456+00:00'
            ],
            'Seven digits, database'   => [
                'value'           => '2026-02-17 10:30:00.1234569',
                'expectedIso8601' => '2026-02-17T10:30:00.123456+00:00'
            ],
            'Seven digits, unpadded'   => [
                'value'           => '2026-2-7 8:27:21.1234569',
                'expectedIso8601' => '2026-02-07T08:27:21.123456+00:00'
            ],
            'Seven digits, SQL Server' => [
                'value'           => '2007-05-08 12:35:29.1234567 +12:15',
                'expectedIso8601' => '2007-05-08T00:20:29.123456+00:00'
            ],
            'Nine digits, all nines'   => [
                'value'           => '2026-02-17T10:30:59.999999999+00:00',
                'expectedIso8601' => '2026-02-17T10:30:59.999999+00:00'
            ],
            'Nine digits, with offset' => [
                'value'           => '2026-02-17T10:30:00.987654321-03:00',
                'expectedIso8601' => '2026-02-17T13:30:00.987654+00:00'
            ]
        ];
    }

    public static function invalidStringsDataProvider(): array
    {
        return [
            'Date only'                              => ['value' => '2026-02-17'],
            'Time only'                              => ['value' => '10:30:00'],
            'Plain text'                             => ['value' => 'not-a-date'],
            'Invalid day'                            => ['value' => '2026-02-30T10:30:00+00:00'],
            'Empty string'                           => ['value' => ''],
            'Invalid month'                          => ['value' => '2026-13-17T10:30:00+00:00'],
            'Missing offset'                         => ['value' => '2026-02-17T10:30:00'],
            'Truncated offset'                       => ['value' => '2026-02-17T10:30:00+00'],
            'Slash-separated date'                   => ['value' => '2026/02/17T10:30:00+00:00'],
            'Offset hour above 23'                   => ['value' => '2026-02-17T10:30:00+24:00'],
            'Offset minute above 59'                 => ['value' => '2026-02-17T10:30:00+05:60'],
            'Unix timestamp as string'               => ['value' => '1771324200'],
            'Offset far beyond a day'                => ['value' => '2026-02-17T10:30:00+99:99'],
            'Fraction without digits'                => ['value' => '2026-02-17T10:30:00.Z'],
            'Database format with invalid day'       => ['value' => '2026-02-30 08:27:21.106011'],
            'Database format with T separator'       => ['value' => '2026-02-17T08:27:21.106011'],
            'Database format with invalid month'     => ['value' => '2026-13-17 08:27:21.106011'],
            'Fractional ISO 8601 with invalid day'   => ['value' => '2026-02-30T10:30:00.000000+00:00'],
            'Fractional ISO 8601 with invalid month' => ['value' => '2026-13-17T10:30:00.123456+00:00'],
            'Hour above 23'                          => ['value' => '2026-02-17T24:00:00Z'],
            'Leap second'                            => ['value' => '1990-12-31T23:59:60Z'],
            'Day above 30 in April'                  => ['value' => '2026-04-31T10:30:00Z'],
            'Leap day in a common year'              => ['value' => '1900-02-29T10:30:00Z'],
            'Digits after the seconds'               => ['value' => '2026-02-17T10:30:001Z'],
            'Space before the offset'                => ['value' => '2026-02-17T10:30:00 Z'],
            'Plus sign lost in a URL'                => ['value' => '2026-02-17 10:30:00 03:00'],
            'Database format, two digit year'        => ['value' => '26-02-17 08:27:21'],
            'Database format, three digit year'      => ['value' => '202-02-17 08:27:21'],
            'Database format, day next to hour'      => ['value' => '2026-02-1708:27:21'],
            'Database format, ambiguous day'         => ['value' => '2026-02-108:27:21'],
            'Database format, ambiguous hour'        => ['value' => '2026-02-18:27:21'],
            'Database format, unpadded false day'    => ['value' => '2026-2-30 10:30:00'],
            'Database format, offset hour 24'        => ['value' => '2026-02-17 10:30:00+24'],
            'Database format, offset minute 60'      => ['value' => '2026-02-17 10:30:00+05:60'],
            'Database format, offset with seconds'   => ['value' => '1900-02-17 10:30:00-04:56:02'],
            'Database format, two spaces, offset'    => ['value' => '2026-02-17 10:30:00  +00:00']
        ];
    }

    public static function orderedMomentsDataProvider(): array
    {
        return [
            'One microsecond apart'             => [
                'earlier' => Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00'),
                'later'   => Instant::fromString(value: '2026-02-17T10:30:00.123457+00:00')
            ],
            'Both ends of the four digit years' => [
                'earlier' => Instant::fromString(value: '0000-01-01T00:00:00+00:00'),
                'later'   => Instant::fromString(value: '9999-12-31T23:59:59.999999+00:00')
            ],
            'Before and after the year 0000'    => [
                'earlier' => Instant::fromUnixSeconds(seconds: -62167219201),
                'later'   => Instant::fromUnixSeconds(seconds: -62167219200)
            ],
            'Both before the year 0000'         => [
                'earlier' => Instant::fromUnixSeconds(seconds: -99999999999),
                'later'   => Instant::fromUnixSeconds(seconds: -62167219201)
            ],
            'Years with a different width'      => [
                'earlier' => Instant::fromUnixSeconds(seconds: PHP_INT_MIN),
                'later'   => Instant::fromUnixSeconds(seconds: -99999999999)
            ]
        ];
    }

    public static function boundaryStringsDataProvider(): array
    {
        return [
            'Latest moment'                          => [
                'value'           => '9999-12-31T23:59:59.999999+00:00',
                'expectedIso8601' => '9999-12-31T23:59:59.999999+00:00'
            ],
            'Latest second in another offset'        => [
                'value'           => '9999-12-31T22:59:59-01:00',
                'expectedIso8601' => '9999-12-31T23:59:59.000000+00:00'
            ],
            'Earliest four digit year'               => [
                'value'           => '0000-01-01T00:00:00Z',
                'expectedIso8601' => '0000-01-01T00:00:00.000000+00:00'
            ],
            'Leap day of the year 0000'              => [
                'value'           => '0000-02-29T00:00:00Z',
                'expectedIso8601' => '0000-02-29T00:00:00.000000+00:00'
            ],
            'Year 0001 already in the year 0000'     => [
                'value'           => '0001-01-01T00:00:00+01:00',
                'expectedIso8601' => '0000-12-31T23:00:00.000000+00:00'
            ],
            'Year 0000 already in the previous year' => [
                'value'           => '0000-01-01T00:00:00+01:00',
                'expectedIso8601' => '-0001-12-31T23:00:00.000000+00:00'
            ]
        ];
    }

    public static function subtractedYearsDataProvider(): array
    {
        return [
            'Sydney, later occurrence'   => [
                'value'           => '2028-04-03T16:33:00.123456+00:00',
                'years'           => 1,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T16:33:00.123456+00:00'
            ],
            'Berlin, later occurrence'   => [
                'value'           => '2028-10-31T01:33:00.123456+00:00',
                'years'           => 1,
                'identifier'      => 'Europe/Berlin',
                'expectedIso8601' => '2027-10-31T01:33:00.123456+00:00'
            ],
            'Sydney, earlier occurrence' => [
                'value'           => '2031-04-03T15:33:00.123456+00:00',
                'years'           => 4,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T15:33:00.123456+00:00'
            ]
        ];
    }

    public static function unmovedInstantsDataProvider(): array
    {
        return [
            'Berlin, later occurrence'      => [
                'value'      => '2027-10-31T01:33:00.999999+00:00',
                'identifier' => 'Europe/Berlin'
            ],
            'London, later occurrence'      => [
                'value'      => '2027-10-31T01:33:00.999999+00:00',
                'identifier' => 'Europe/London'
            ],
            'Sydney, later occurrence'      => [
                'value'      => '2027-04-03T16:33:00.999999+00:00',
                'identifier' => 'Australia/Sydney'
            ],
            'Algiers, later occurrence'     => [
                'value'      => '1979-10-25T23:30:00.999999+00:00',
                'identifier' => 'Africa/Algiers'
            ],
            'Berlin, earlier occurrence'    => [
                'value'      => '2027-10-31T00:33:00.123456+00:00',
                'identifier' => 'Europe/Berlin'
            ],
            'El Aaiun, later occurrence'    => [
                'value'      => '2019-05-05T02:30:00.999999+00:00',
                'identifier' => 'Africa/El_Aaiun'
            ],
            'Latest moment, west of UTC'    => [
                'value'      => '9999-12-31T23:59:59.999999+00:00',
                'identifier' => 'America/New_York'
            ],
            'London, earlier occurrence'    => [
                'value'      => '2027-10-31T00:33:00.123456+00:00',
                'identifier' => 'Europe/London'
            ],
            'New York, later occurrence'    => [
                'value'      => '2027-11-07T06:33:00.999999+00:00',
                'identifier' => 'America/New_York'
            ],
            'Sydney, earlier occurrence'    => [
                'value'      => '2027-04-03T15:33:00.123456+00:00',
                'identifier' => 'Australia/Sydney'
            ],
            'Algiers, earlier occurrence'   => [
                'value'      => '1979-10-25T22:30:00.123456+00:00',
                'identifier' => 'Africa/Algiers'
            ],
            'Catamarca, later occurrence'   => [
                'value'      => '2004-06-01T03:30:00.999999+00:00',
                'identifier' => 'America/Argentina/Catamarca'
            ],
            'Lord Howe, later occurrence'   => [
                'value'      => '2027-04-03T15:15:00.999999+00:00',
                'identifier' => 'Australia/Lord_Howe'
            ],
            'El Aaiun, earlier occurrence'  => [
                'value'      => '2019-05-05T01:30:00.123456+00:00',
                'identifier' => 'Africa/El_Aaiun'
            ],
            'New York, earlier occurrence'  => [
                'value'      => '2027-11-07T05:33:00.123456+00:00',
                'identifier' => 'America/New_York'
            ],
            'Catamarca, earlier occurrence' => [
                'value'      => '2004-06-01T02:30:00.123456+00:00',
                'identifier' => 'America/Argentina/Catamarca'
            ],
            'First moment of the year 0001' => [
                'value'      => '0001-01-01T00:00:00.000000+00:00',
                'identifier' => 'UTC'
            ],
            'Lord Howe, earlier occurrence' => [
                'value'      => '2027-04-03T14:45:00.123456+00:00',
                'identifier' => 'Australia/Lord_Howe'
            ]
        ];
    }

    public static function subtractedMonthsDataProvider(): array
    {
        return [
            'Berlin, later occurrence'      => [
                'value'           => '2027-12-31T01:33:00.123456+00:00',
                'months'          => 2,
                'identifier'      => 'Europe/Berlin',
                'expectedIso8601' => '2027-10-31T01:33:00.123456+00:00'
            ],
            'London, later occurrence'      => [
                'value'           => '2027-12-31T01:33:00.123456+00:00',
                'months'          => 2,
                'identifier'      => 'Europe/London',
                'expectedIso8601' => '2027-10-31T01:33:00.123456+00:00'
            ],
            'Sydney, later occurrence'      => [
                'value'           => '2027-07-03T16:33:00.123456+00:00',
                'months'          => 3,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T16:33:00.123456+00:00'
            ],
            'Berlin, earlier occurrence'    => [
                'value'           => '2028-08-31T00:33:00.123456+00:00',
                'months'          => 10,
                'identifier'      => 'Europe/Berlin',
                'expectedIso8601' => '2027-10-31T00:33:00.123456+00:00'
            ],
            'London, earlier occurrence'    => [
                'value'           => '2028-08-31T00:33:00.123456+00:00',
                'months'          => 10,
                'identifier'      => 'Europe/London',
                'expectedIso8601' => '2027-10-31T00:33:00.123456+00:00'
            ],
            'New York, later occurrence'    => [
                'value'           => '2027-12-07T06:33:00.123456+00:00',
                'months'          => 1,
                'identifier'      => 'America/New_York',
                'expectedIso8601' => '2027-11-07T06:33:00.123456+00:00'
            ],
            'Sydney, earlier occurrence'    => [
                'value'           => '2027-12-03T15:33:00.123456+00:00',
                'months'          => 8,
                'identifier'      => 'Australia/Sydney',
                'expectedIso8601' => '2027-04-03T15:33:00.123456+00:00'
            ],
            'Lord Howe, later occurrence'   => [
                'value'           => '2027-07-03T15:15:00.123456+00:00',
                'months'          => 3,
                'identifier'      => 'Australia/Lord_Howe',
                'expectedIso8601' => '2027-04-03T15:15:00.123456+00:00'
            ],
            'New York, earlier occurrence'  => [
                'value'           => '2028-07-07T05:33:00.123456+00:00',
                'months'          => 8,
                'identifier'      => 'America/New_York',
                'expectedIso8601' => '2027-11-07T05:33:00.123456+00:00'
            ],
            'Lord Howe, earlier occurrence' => [
                'value'           => '2027-12-03T14:45:00.123456+00:00',
                'months'          => 8,
                'identifier'      => 'Australia/Lord_Howe',
                'expectedIso8601' => '2027-04-03T14:45:00.123456+00:00'
            ]
        ];
    }

    public static function unprintableStringsDataProvider(): array
    {
        return [
            'Escape sequence'              => [
                'value'        => "\e[31m2026-02-17T10:30:00Z",
                'expectedText' => '\033[31m2026-02-17T10:30:00Z'
            ],
            'Trailing newline'             => [
                'value'        => "2026-02-17T10:30:00Z\n",
                'expectedText' => '2026-02-17T10:30:00Z\n'
            ],
            'Text that is not UTF-8'       => [
                'value'        => "\xFF\x80",
                'expectedText' => '\377\200'
            ],
            'Null byte after an offset'    => [
                'value'        => "2026-02-17T10:30:00Z\0",
                'expectedText' => '2026-02-17T10:30:00Z\000'
            ],
            'Null byte in database format' => [
                'value'        => "2026-02-17 10:30:00\0",
                'expectedText' => '2026-02-17 10:30:00\000'
            ]
        ];
    }

    public static function unreachableStringsDataProvider(): array
    {
        return [
            'First second after the range'  => ['value' => '9999-12-31T23:00:00-01:00'],
            'Last second of a local day'    => ['value' => '9999-12-31T23:59:59-01:00'],
            'Fractional seconds and offset' => ['value' => '9999-12-31T23:59:59.999999-00:01'],
            'Database text with an offset'  => ['value' => '9999-12-31 23:59:59-03']
        ];
    }

    public static function boundaryUnixSecondsDataProvider(): array
    {
        return [
            'Latest second'        => [
                'seconds'         => 253402300799,
                'expectedIso8601' => '9999-12-31T23:59:59+00:00'
            ],
            'Earliest second'      => [
                'seconds'         => PHP_INT_MIN,
                'expectedIso8601' => '-292277022657-01-27T08:29:52+00:00'
            ],
            'Before the year 0000' => [
                'seconds'         => -62167219201,
                'expectedIso8601' => '-0001-12-31T23:59:59+00:00'
            ]
        ];
    }

    public static function fractionalDistancesDataProvider(): array
    {
        return [
            'One second and a half'        => [
                'from'            => '2026-01-01T00:00:00.250000+00:00',
                'to'              => '2026-01-01T00:00:01.750000+00:00',
                'expectedSeconds' => 1
            ],
            'Exactly one second apart'     => [
                'from'            => '2026-01-01T00:00:00.900000+00:00',
                'to'              => '2026-01-01T00:00:01.900000+00:00',
                'expectedSeconds' => 1
            ],
            'Across the year 0000'         => [
                'from'            => '0000-01-01T00:00:00.500000+01:00',
                'to'              => '0000-01-01T00:00:00.000000+00:00',
                'expectedSeconds' => 3599
            ],
            'A fifth of a second apart'    => [
                'from'            => '2026-01-01T00:00:00.900000+00:00',
                'to'              => '2026-01-01T00:00:01.100000+00:00',
                'expectedSeconds' => 0
            ],
            'One microsecond short of two' => [
                'from'            => '2026-01-01T00:00:00.000001+00:00',
                'to'              => '2026-01-01T00:00:02.000000+00:00',
                'expectedSeconds' => 1
            ]
        ];
    }

    public static function unprojectableMomentsDataProvider(): array
    {
        return [
            'Last second of the year 0000'       => ['seconds' => -62135596801, 'identifier' => 'UTC'],
            'Earliest moment, west of UTC'       => ['seconds' => PHP_INT_MIN, 'identifier' => 'America/New_York'],
            'First day of the year 0001, behind' => ['seconds' => -62135596800, 'identifier' => 'America/New_York'],
            'Last day of the year 9999, ahead'   => ['seconds' => 253402300799, 'identifier' => 'Asia/Tokyo']
        ];
    }

    public static function unreachableDurationsDataProvider(): array
    {
        return [
            'One second past the range'       => ['value' => '9999-12-31T23:59:59+00:00', 'seconds' => 1],
            'Longest duration from the epoch' => ['value' => '1970-01-01T00:00:00+00:00', 'seconds' => PHP_INT_MAX],
            'Year with more than four digits' => ['value' => '1970-01-01T00:00:00+00:00', 'seconds' => 99999999999999]
        ];
    }

    public static function validDatabaseStringsDataProvider(): array
    {
        return [
            'End of day'                    => [
                'value'           => '2026-12-31 23:59:59.999999',
                'expectedIso8601' => '2026-12-31T23:59:59+00:00'
            ],
            'Full microseconds'             => [
                'value'           => '2026-02-17 08:27:21.106011',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Midnight with zeros'           => [
                'value'           => '2026-01-01 00:00:00.000000',
                'expectedIso8601' => '2026-01-01T00:00:00+00:00'
            ],
            'Without microseconds'          => [
                'value'           => '2026-02-17 08:27:21',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Three digit fraction'          => [
                'value'           => '2026-02-17 08:27:21.106',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Single digit fraction'         => [
                'value'           => '2026-02-17 08:27:21.1',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Midnight without microseconds' => [
                'value'           => '2026-01-01 00:00:00',
                'expectedIso8601' => '2026-01-01T00:00:00+00:00'
            ],
            'Offset in hours, UTC'          => [
                'value'           => '2026-02-17 08:27:21.106011+00',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Offset in hours, negative'     => [
                'value'           => '1997-12-17 07:37:16-08',
                'expectedIso8601' => '1997-12-17T15:37:16+00:00'
            ],
            'Offset in hours, positive'     => [
                'value'           => '2026-02-17 08:27:21+09',
                'expectedIso8601' => '2026-02-16T23:27:21+00:00'
            ],
            'Offset with minutes'           => [
                'value'           => '2026-02-17 08:27:21+05:30',
                'expectedIso8601' => '2026-02-17T02:57:21+00:00'
            ],
            'Offset with minutes, UTC'      => [
                'value'           => '2026-02-17 10:30:00+00:00',
                'expectedIso8601' => '2026-02-17T10:30:00+00:00'
            ],
            'Offset below one hour'         => [
                'value'           => '1970-02-17 10:30:00-00:44',
                'expectedIso8601' => '1970-02-17T11:14:00+00:00'
            ],
            'Offset after a space'          => [
                'value'           => '2026-02-17 08:27:21 -03:00',
                'expectedIso8601' => '2026-02-17T11:27:21+00:00'
            ],
            'Zulu designator'               => [
                'value'           => '2026-02-17 08:27:21Z',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Zulu designator after a space' => [
                'value'           => '2026-02-17 08:27:21 z',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Without leading zeros'         => [
                'value'           => '2026-2-7 8:27:21',
                'expectedIso8601' => '2026-02-07T08:27:21+00:00'
            ],
            'Two spaces'                    => [
                'value'           => '2026-02-17  08:27:21',
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Tab'                           => [
                'value'           => "2026-02-17\t08:27:21",
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'No-break space'                => [
                'value'           => "2026-02-17\u{A0}08:27:21",
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ],
            'Narrow no-break space'         => [
                'value'           => "2026-02-17\u{202F}08:27:21",
                'expectedIso8601' => '2026-02-17T08:27:21+00:00'
            ]
        ];
    }

    public static function unreachableUnixSecondsDataProvider(): array
    {
        return [
            'Longest timestamp'            => ['seconds' => PHP_INT_MAX],
            'First second after the range' => ['seconds' => 253402300800]
        ];
    }
}
