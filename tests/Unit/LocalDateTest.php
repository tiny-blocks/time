<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Exceptions\InvalidLocalDate;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;

final class LocalDateTest extends TestCase
{
    public function testIsAfterWhenAfterThenTrue(): void
    {
        /** @Given a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @And an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether the later date is after the earlier */
        $isAfter = $later->isAfter(other: $earlier);

        /** @Then the later date is after the earlier */
        self::assertTrue($isAfter);
    }

    public function testIsAfterWhenEqualThenFalse(): void
    {
        /** @Given two dates representing the same day */
        $first = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And another date representing the same day */
        $second = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether one date is after the other */
        $isAfter = $first->isAfter(other: $second);

        /** @Then isAfter returns false for equal dates */
        self::assertFalse($isAfter);
    }

    public function testIsAfterWhenBeforeThenFalse(): void
    {
        /** @Given an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @When checking whether the earlier date is after the later */
        $isAfter = $earlier->isAfter(other: $later);

        /** @Then the earlier date is not after the later */
        self::assertFalse($isAfter);
    }

    public function testIsBeforeWhenAfterThenFalse(): void
    {
        /** @Given a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @And an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether the later date is before the earlier */
        $isBefore = $later->isBefore(other: $earlier);

        /** @Then the later date is not before the earlier */
        self::assertFalse($isBefore);
    }

    public function testIsBeforeWhenBeforeThenTrue(): void
    {
        /** @Given an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @When checking whether the earlier date is before the later */
        $isBefore = $earlier->isBefore(other: $later);

        /** @Then the earlier date is before the later */
        self::assertTrue($isBefore);
    }

    public function testIsBeforeWhenEqualThenFalse(): void
    {
        /** @Given two dates representing the same day */
        $first = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And another date representing the same day */
        $second = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether one date is before the other */
        $isBefore = $first->isBefore(other: $second);

        /** @Then isBefore returns false for equal dates */
        self::assertFalse($isBefore);
    }

    public function testEqualsWhenSameDateThenIsTrue(): void
    {
        /** @Given two LocalDates built separately from the same date */
        $one = LocalDate::fromString(value: '2026-02-17');
        $other = LocalDate::of(year: 2026, month: 2, day: 17);

        /** @Then they are equal by value and share the hash code */
        self::assertTrue($one->equals(other: $other));
        self::assertSame($one->hashCode(), $other->hashCode());
    }

    public function testIsAfterOrEqualWhenAfterThenTrue(): void
    {
        /** @Given a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @And an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether the later date is after or equal to the earlier */
        $isAfterOrEqual = $later->isAfterOrEqual(other: $earlier);

        /** @Then the later date is after or equal to the earlier */
        self::assertTrue($isAfterOrEqual);
    }

    public function testIsAfterOrEqualWhenEqualThenTrue(): void
    {
        /** @Given two dates representing the same day */
        $first = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And another date representing the same day */
        $second = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether one date is after or equal to the other */
        $isAfterOrEqual = $first->isAfterOrEqual(other: $second);

        /** @Then isAfterOrEqual returns true for equal dates */
        self::assertTrue($isAfterOrEqual);
    }

    public function testIsBeforeOrEqualWhenEqualThenTrue(): void
    {
        /** @Given two dates representing the same day */
        $first = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And another date representing the same day */
        $second = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether one date is before or equal to the other */
        $isBeforeOrEqual = $first->isBeforeOrEqual(other: $second);

        /** @Then isBeforeOrEqual returns true for equal dates */
        self::assertTrue($isBeforeOrEqual);
    }

    public function testCompareToWhenEqualThenReturnsZero(): void
    {
        /** @Given a date */
        $date = LocalDate::of(year: 2026, month: 9, day: 30);

        /** @When comparing it with an equal date */
        $comparison = $date->compareTo(other: LocalDate::of(year: 2026, month: 9, day: 30));

        /** @Then the result is zero */
        self::assertSame(0, $comparison);
    }

    public function testIsAfterOrEqualWhenBeforeThenFalse(): void
    {
        /** @Given an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @When checking whether the earlier date is after or equal to the later */
        $isAfterOrEqual = $earlier->isAfterOrEqual(other: $later);

        /** @Then the earlier date is not after or equal to the later */
        self::assertFalse($isAfterOrEqual);
    }

    public function testIsBeforeOrEqualWhenAfterThenFalse(): void
    {
        /** @Given a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @And an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When checking whether the later date is before or equal to the earlier */
        $isBeforeOrEqual = $later->isBeforeOrEqual(other: $earlier);

        /** @Then the later date is not before or equal to the earlier */
        self::assertFalse($isBeforeOrEqual);
    }

    public function testIsBeforeOrEqualWhenBeforeThenTrue(): void
    {
        /** @Given an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @And a later date */
        $later = LocalDate::of(year: 2026, month: 5, day: 24);

        /** @When checking whether the earlier date is before or equal to the later */
        $isBeforeOrEqual = $earlier->isBeforeOrEqual(other: $later);

        /** @Then the earlier date is before or equal to the later */
        self::assertTrue($isBeforeOrEqual);
    }

    public function testOfWhenDayZeroThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <1>, and day <0> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with day zero */
        LocalDate::of(year: 2026, month: 1, day: 0);
    }

    public function testEqualsWhenDifferentDateThenIsFalse(): void
    {
        /** @Given two LocalDates one day apart */
        $one = LocalDate::fromString(value: '2026-02-17');
        $other = LocalDate::fromString(value: '2026-02-18');

        /** @Then they are not equal and the hash codes differ */
        self::assertFalse($one->equals(other: $other));
        self::assertNotSame($one->hashCode(), $other->hashCode());
    }

    public function testMonthWhenDecemberThenReturnsTwelve(): void
    {
        /** @Given a LocalDate in December */
        $date = LocalDate::of(year: 2026, month: 12, day: 25);

        /** @When reading its month */
        $month = $date->month();

        /** @Then it has both digits */
        self::assertSame(12, $month);
    }

    public function testOfWhenYearZeroThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <0>, month <1>, and day <1> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with year zero */
        LocalDate::of(year: 0, month: 1, day: 1);
    }

    public function testOfWhenMonthZeroThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <0>, and day <1> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with month zero */
        LocalDate::of(year: 2026, month: 0, day: 1);
    }

    public function testPlusDaysWhenZeroThenReturnsSameDate(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding zero days */
        $shifted = $date->plusDays(days: 0);

        /** @Then the result is the same date */
        self::assertSame('2026-05-23', $shifted->toIso8601());
    }

    public function testDayOfWeekWhenMondayThenReturnsMonday(): void
    {
        /** @Given a LocalDate known to be a Monday */
        $date = LocalDate::of(year: 2026, month: 5, day: 25);

        /** @When retrieving the day of the week */
        $dayOfWeek = $date->dayOfWeek();

        /** @Then the day of the week is Monday */
        self::assertSame(DayOfWeek::Monday, $dayOfWeek);
    }

    public function testMinusDaysWhenZeroThenReturnsSameDate(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When subtracting zero days */
        $shifted = $date->minusDays(days: 0);

        /** @Then the result is the same date */
        self::assertSame('2026-05-23', $shifted->toIso8601());
    }

    public function testCompareToWhenLaterThenReturnsPositive(): void
    {
        /** @Given a later date */
        $later = LocalDate::of(year: 2026, month: 10, day: 1);

        /** @And an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 9, day: 30);

        /** @When comparing the first with the second */
        $comparison = $later->compareTo(other: $earlier);

        /** @Then the result is a positive number */
        self::assertGreaterThan(0, $comparison);
    }

    public function testOfWhenDayAboveMaxThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <1>, and day <32> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with day 32 */
        LocalDate::of(year: 2026, month: 1, day: 32);
    }

    public function testPlusDaysWhenPositiveThenShiftsForward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding 7 days */
        $shifted = $date->plusDays(days: 7);

        /** @Then the result is 7 days later */
        self::assertSame('2026-05-30', $shifted->toIso8601());
    }

    public function testPlusYearsWhenCommonDateThenShiftsYear(): void
    {
        /** @Given a LocalDate on a common day */
        $date = LocalDate::of(year: 2026, month: 5, day: 15);

        /** @When adding two years */
        $shifted = $date->plusYears(years: 2);

        /** @Then the year is shifted forward, and the month and day are preserved */
        self::assertSame('2028-05-15', $shifted->toIso8601());
    }

    #[DataProvider('invalidStringsDataProvider')]
    public function testTryFromStringWhenInvalidValueThenNull(string $value): void
    {
        /** @Given a string that is not a calendar date */
        /** @When trying to create a LocalDate from it */
        $date = LocalDate::tryFromString(value: $value);

        /** @Then there is no date */
        self::assertNull($date);
    }

    public function testFromStringThenRoundTripsThroughIso8601(): void
    {
        /** @Given a date string in ISO 8601 format */
        $value = '2026-05-23';

        /** @When parsing and then formatting */
        $iso = LocalDate::fromString(value: $value)->toIso8601();

        /** @Then the output is identical to the input */
        self::assertSame($value, $iso);
    }

    public function testMinusDaysWhenNegativeThenShiftsForward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When subtracting -3 days (equivalent to adding 3) */
        $shifted = $date->minusDays(days: -3);

        /** @Then the result is 3 days later */
        self::assertSame('2026-05-26', $shifted->toIso8601());
    }

    public function testMinusYearsWhenCommonDateThenShiftsYear(): void
    {
        /** @Given a LocalDate on a common day */
        $date = LocalDate::of(year: 2026, month: 5, day: 15);

        /** @When subtracting two years */
        $shifted = $date->minusYears(years: 2);

        /** @Then the year is shifted backward, and the month and day are preserved */
        self::assertSame('2024-05-15', $shifted->toIso8601());
    }

    public function testOfWhenValidComponentsThenDateIsCreated(): void
    {
        /** @When creating a LocalDate from valid components */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @Then the accessors reflect the given components */
        self::assertSame(23, $date->dayOfMonth());
        self::assertSame(5, $date->month());
        self::assertSame(2026, $date->year());
        self::assertSame('2026-05-23', $date->toIso8601());
    }

    public function testPlusDaysWhenNegativeThenShiftsBackward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding -3 days (equivalent to subtracting 3) */
        $shifted = $date->plusDays(days: -3);

        /** @Then the result is 3 days earlier */
        self::assertSame('2026-05-20', $shifted->toIso8601());
    }

    public function testTodayWhenUtcThenDateIsWithinCurrentDay(): void
    {
        /** @Given the current UTC date before calling today */
        $before = new DateTimeImmutable(datetime: 'now', timezone: new DateTimeZone('UTC'))->format('Y-m-d');

        /** @When getting today's local date in UTC */
        $today = LocalDate::today(zone: Timezone::utc());

        /** @And the current UTC date after calling today */
        $after = new DateTimeImmutable(datetime: 'now', timezone: new DateTimeZone('UTC'))->format('Y-m-d');

        /** @Then today's date falls within the before/after bracket */
        self::assertGreaterThanOrEqual($before, $today->toIso8601());
        self::assertLessThanOrEqual($after, $today->toIso8601());
    }

    public function testCompareToWhenEarlierThenReturnsNegative(): void
    {
        /** @Given an earlier date */
        $earlier = LocalDate::of(year: 2026, month: 9, day: 30);

        /** @And a later date */
        $later = LocalDate::of(year: 2026, month: 10, day: 1);

        /** @When comparing the first with the second */
        $comparison = $earlier->compareTo(other: $later);

        /** @Then the result is a negative number */
        self::assertLessThan(0, $comparison);
    }

    public function testMinusDaysWhenPositiveThenShiftsBackward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When subtracting 7 days */
        $shifted = $date->minusDays(days: 7);

        /** @Then the result is 7 days earlier */
        self::assertSame('2026-05-16', $shifted->toIso8601());
    }

    public function testDayOfWeekWhenSaturdayThenReturnsSaturday(): void
    {
        /** @Given a LocalDate known to be a Saturday */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When retrieving the day of the week */
        $dayOfWeek = $date->dayOfWeek();

        /** @Then the day of the week is Saturday */
        self::assertSame(DayOfWeek::Saturday, $dayOfWeek);
    }

    public function testMinusMonthsWhenNegativeThenShiftsForward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 1, day: 15);

        /** @When subtracting -1 month (equivalent to adding 1) */
        $shifted = $date->minusMonths(months: -1);

        /** @Then the result is one month later */
        self::assertSame('2026-02-15', $shifted->toIso8601());
    }

    public function testOfWhenLeapDayOnLeapYearThenDateIsCreated(): void
    {
        /** @When creating a LocalDate for February 29 on a leap year */
        $date = LocalDate::of(year: 2024, month: 2, day: 29);

        /** @Then the date is created successfully */
        self::assertSame('2024-02-29', $date->toIso8601());
    }

    public function testOfWhenYearAboveLimitThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <10000>, month <1>, and day <1> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with year 10000 (above 4-digit limit) */
        LocalDate::of(year: 10000, month: 1, day: 1);
    }

    public function testPlusMonthsWhenNegativeThenShiftsBackward(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 3, day: 15);

        /** @When adding -1 month (equivalent to subtracting 1) */
        $shifted = $date->plusMonths(months: -1);

        /** @Then the result is one month earlier */
        self::assertSame('2026-02-15', $shifted->toIso8601());
    }

    public function testOfWhenMonthAboveRangeThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <13>, and day <1> do not form a valid calendar date.');

        /** @When trying to create a LocalDate with month 13 */
        LocalDate::of(year: 2026, month: 13, day: 1);
    }

    public function testFromStringWhenValidIso8601ThenDateIsCreated(): void
    {
        /** @When creating a LocalDate from a valid ISO 8601 date string */
        $date = LocalDate::fromString(value: '2026-05-23');

        /** @Then the accessors reflect the parsed date */
        self::assertSame(23, $date->dayOfMonth());
        self::assertSame(5, $date->month());
        self::assertSame(2026, $date->year());
        self::assertSame('2026-05-23', $date->toIso8601());
    }

    public function testPlusMonthsWhenZeroThenReturnsEquivalentDate(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding zero months */
        $shifted = $date->plusMonths(months: 0);

        /** @Then the result is an equivalent date */
        self::assertSame('2026-05-23', $shifted->toIso8601());
    }

    public function testPlusYearsWhenLandsOnMaximumYearThenSucceeds(): void
    {
        /** @Given a date one year below the maximum supported year */
        $date = LocalDate::of(year: 9998, month: 5, day: 15);

        /** @When adding one year to reach the maximum year */
        $shifted = $date->plusYears(years: 1);

        /** @Then the result lands on the maximum supported year */
        self::assertSame('9999-05-15', $shifted->toIso8601());
    }

    public function testPlusYearsWhenLandsOnMinimumYearThenSucceeds(): void
    {
        /** @Given a date one year above the minimum supported year */
        $date = LocalDate::of(year: 2, month: 5, day: 15);

        /** @When subtracting one year to reach the minimum year */
        $shifted = $date->plusYears(years: -1);

        /** @Then the result lands on the minimum supported year */
        self::assertSame('0001-05-15', $shifted->toIso8601());
    }

    public function testPlusYearsWhenLeapDayThenClampsToTwentyEight(): void
    {
        /** @Given the leap day of a leap year */
        $date = LocalDate::of(year: 2024, month: 2, day: 29);

        /** @When adding one year to a common year */
        $shifted = $date->plusYears(years: 1);

        /** @Then the day is clamped to the last day of February */
        self::assertSame('2025-02-28', $shifted->toIso8601());
    }

    public function testMinusYearsWhenLeapDayThenClampsToTwentyEight(): void
    {
        /** @Given the leap day of a leap year */
        $date = LocalDate::of(year: 2024, month: 2, day: 29);

        /** @When subtracting one year to a common year */
        $shifted = $date->minusYears(years: 1);

        /** @Then the day is clamped to the last day of February */
        self::assertSame('2023-02-28', $shifted->toIso8601());
    }

    public function testOfWhenInvalidDayForMonthThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <4>, and day <31> do not form a valid calendar date.');

        /** @When trying to create April 31 (April has 30 days) */
        LocalDate::of(year: 2026, month: 4, day: 31);
    }

    public function testOfWhenYearAtMaximumBoundaryThenDateIsCreated(): void
    {
        /** @When creating a LocalDate with year 9999 (maximum) */
        $date = LocalDate::of(year: 9999, month: 12, day: 31);

        /** @Then the date is created successfully */
        self::assertSame('9999-12-31', $date->toIso8601());
    }

    public function testOfWhenYearAtMinimumBoundaryThenDateIsCreated(): void
    {
        /** @When creating a LocalDate with year 1 (minimum) */
        $date = LocalDate::of(year: 1, month: 1, day: 1);

        /** @Then the date is created successfully */
        self::assertSame('0001-01-01', $date->toIso8601());
    }

    public function testPlusMonthsWhenTargetIsJuneThenClampsToThirty(): void
    {
        /** @Given the last day of May */
        $date = LocalDate::of(year: 2026, month: 5, day: 31);

        /** @When adding one month to reach June */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the last day of June */
        self::assertSame('2026-06-30', $shifted->toIso8601());
    }

    public function testInstantToLocalDateWhenUtcMidnightThenSameDate(): void
    {
        /** @Given an Instant at midnight UTC on a known date */
        $instant = Instant::fromString(value: '2026-05-23T00:00:00+00:00');

        /** @When projecting into UTC */
        $localDate = $instant->toLocalDate(zone: Timezone::utc());

        /** @Then the local date matches the UTC date */
        self::assertSame('2026-05-23', $localDate->toIso8601());
    }

    public function testPlusDaysWhenCrossesLeapDayThenIncludesLeapDay(): void
    {
        /** @Given February 28 of a leap year */
        $date = LocalDate::of(year: 2024, month: 2, day: 28);

        /** @When adding 1 day */
        $shifted = $date->plusDays(days: 1);

        /** @Then the result is the leap day */
        self::assertSame('2024-02-29', $shifted->toIso8601());
    }

    public function testPlusDaysWhenCrossesYearBoundaryThenShiftsYear(): void
    {
        /** @Given the last day of the year */
        $date = LocalDate::of(year: 2026, month: 12, day: 31);

        /** @When adding 1 day */
        $shifted = $date->plusDays(days: 1);

        /** @Then the result is the first day of the following year */
        self::assertSame('2027-01-01', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenLandsOnMaximumMonthThenSucceeds(): void
    {
        /** @Given a date one month below the last month of the maximum year */
        $date = LocalDate::of(year: 9999, month: 11, day: 15);

        /** @When adding one month to reach the last supported month */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the result lands on the last month of the maximum year */
        self::assertSame('9999-12-15', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenLandsOnMinimumMonthThenSucceeds(): void
    {
        /** @Given a date one month above the first month of the minimum year */
        $date = LocalDate::of(year: 1, month: 2, day: 15);

        /** @When subtracting one month to reach the first supported month */
        $shifted = $date->plusMonths(months: -1);

        /** @Then the result lands on the first month of the minimum year */
        self::assertSame('0001-01-15', $shifted->toIso8601());
    }

    #[DataProvider('invalidStringsDataProvider')]
    public function testFromStringWhenInvalidValueThenInvalidLocalDate(string $value): void
    {
        /** @Then an exception indicating an invalid local date value should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $template = 'The value <%s> is not a valid local date.';
        $this->expectExceptionMessage(sprintf($template, $value));

        /** @When trying to create a LocalDate from the invalid string */
        LocalDate::fromString(value: $value);
    }

    public function testMinusDaysWhenCrossesYearBoundaryThenShiftsYear(): void
    {
        /** @Given the first day of the year */
        $date = LocalDate::of(year: 2027, month: 1, day: 1);

        /** @When subtracting 1 day */
        $shifted = $date->minusDays(days: 1);

        /** @Then the result is the last day of the previous year */
        self::assertSame('2026-12-31', $shifted->toIso8601());
    }

    public function testOfWhenLeapDayOnNonLeapYearThenInvalidLocalDate(): void
    {
        /** @Then an exception indicating invalid components should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('Year <2026>, month <2>, and day <29> do not form a valid calendar date.');

        /** @When trying to create February 29 on a non-leap year */
        LocalDate::of(year: 2026, month: 2, day: 29);
    }

    public function testToIso8601WhenLeapDayThenReturnsFormattedString(): void
    {
        /** @Given a LocalDate for a leap day */
        $date = LocalDate::of(year: 2024, month: 2, day: 29);

        /** @When converting to ISO 8601 */
        $iso = $date->toIso8601();

        /** @Then the output is the leap day string */
        self::assertSame('2024-02-29', $iso);
    }

    public function testTryFromStringWhenValidIso8601ThenDateIsCreated(): void
    {
        /** @Given a valid ISO 8601 date string */
        $value = '2026-05-23';

        /** @When trying to create a LocalDate from it */
        $date = LocalDate::tryFromString(value: $value);

        /** @Then the date is the one of the string */
        self::assertSame($value, $date?->toIso8601());
    }

    public function testPlusDaysWhenCrossesMonthBoundaryThenShiftsMonth(): void
    {
        /** @Given a date near the end of May */
        $date = LocalDate::of(year: 2026, month: 5, day: 29);

        /** @When adding 3 days */
        $shifted = $date->plusDays(days: 3);

        /** @Then the result crosses into June */
        self::assertSame('2026-06-01', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenCrossesYearBoundaryThenShiftsYear(): void
    {
        /** @Given a date late in the year */
        $date = LocalDate::of(year: 2026, month: 11, day: 15);

        /** @When adding three months */
        $shifted = $date->plusMonths(months: 3);

        /** @Then the result crosses into the following year */
        self::assertSame('2027-02-15', $shifted->toIso8601());
    }

    #[DataProvider('countedDaysDataProvider')]
    public function testDaysUntilWhenOtherDateGivenThenReturnsSignedDays(string $from, string $to, int $expected): void
    {
        /** @Given two dates */
        /** @When counting the days from the first to the second */
        $days = LocalDate::fromString(value: $from)->daysUntil(other: LocalDate::fromString(value: $to));

        /** @Then the count is negative only when the second date is earlier */
        self::assertSame($expected, $days);
    }

    public function testMinusDaysWhenCrossesMonthBoundaryThenShiftsMonth(): void
    {
        /** @Given the first day of June */
        $date = LocalDate::of(year: 2026, month: 6, day: 1);

        /** @When subtracting 3 days */
        $shifted = $date->minusDays(days: 3);

        /** @Then the result crosses back into May */
        self::assertSame('2026-05-29', $shifted->toIso8601());
    }

    public function testMinusDaysWhenNegativeThenMatchesPlusDaysPositive(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding positive days */
        $viaPlus = $date->plusDays(days: 5);

        /** @And subtracting negative days (same magnitude) */
        $viaMinus = $date->minusDays(days: -5);

        /** @Then both produce the same date */
        self::assertSame($viaPlus->toIso8601(), $viaMinus->toIso8601());
    }

    public function testPlusDaysWhenNegativeThenMatchesMinusDaysPositive(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When subtracting positive days */
        $viaMinus = $date->minusDays(days: 5);

        /** @And adding negative days (same magnitude) */
        $viaPlus = $date->plusDays(days: -5);

        /** @Then both produce the same date */
        self::assertSame($viaMinus->toIso8601(), $viaPlus->toIso8601());
    }

    public function testPlusMonthsWhenDayFitsTargetMonthThenPreservesDay(): void
    {
        /** @Given a LocalDate whose day exists in the target month */
        $date = LocalDate::of(year: 2026, month: 1, day: 15);

        /** @When adding one month */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is preserved without clamping */
        self::assertSame('2026-02-15', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenTargetIsNovemberThenClampsToThirty(): void
    {
        /** @Given the last day of October */
        $date = LocalDate::of(year: 2026, month: 10, day: 31);

        /** @When adding one month to reach November */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the last day of November */
        self::assertSame('2026-11-30', $shifted->toIso8601());
    }

    public function testToIso8601WhenValidDateThenReturnsFormattedString(): void
    {
        /** @Given a LocalDate for a known date */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When converting to ISO 8601 */
        $iso = $date->toIso8601();

        /** @Then the output matches YYYY-MM-DD format */
        self::assertSame('2026-05-23', $iso);
    }

    public function testAtTimeWhenMomentIsAfterYear9999ThenInvalidInstant(): void
    {
        /** @Given the last supported date */
        $date = LocalDate::of(year: 9999, month: 12, day: 31);

        /** @And the New York timezone */
        $newYork = Timezone::from(identifier: 'America/New_York');

        /** @And a time of day that is already in the next year in UTC */
        $time = TimeOfDay::from(hour: 23, minute: 0);

        /** @Then an exception indicating the moment is out of range should be thrown */
        $this->expectException(InvalidInstant::class);

        /** @When combining the date with the time of day */
        $date->atTime(time: $time, zone: $newYork);
    }

    #[DataProvider('earlyYearsDataProvider')]
    public function testDateWhenYearHasLeadingZerosThenItIsNotAbbreviated(
        int $year,
        string $nextDate,
        DayOfWeek $dayOfWeek
    ): void {
        /** @Given the last date of one of the first years, which PHP could read as an abbreviated year */
        $date = LocalDate::of(year: $year, month: 12, day: 31);

        /** @When adding one day */
        $next = $date->plusDays(days: 1);

        /** @Then the result is in the following year */
        self::assertSame($nextDate, $next->toIso8601());

        /** @And the day of the week is the one of that year */
        self::assertSame($dayOfWeek, $date->dayOfWeek());
    }

    public function testInstantToLocalDateWhenEastZoneIsAheadThenNextDate(): void
    {
        /** @Given an Instant at 23:30 UTC on 2026-02-17 */
        $instant = Instant::fromString(value: '2026-02-17T23:30:00+00:00');

        /** @When projecting into Asia/Tokyo (UTC+9) */
        $localDate = $instant->toLocalDate(zone: Timezone::from(identifier: 'Asia/Tokyo'));

        /** @Then the local date is the following day relative to UTC */
        self::assertSame('2026-02-18', $localDate->toIso8601());
    }

    public function testPlusMonthsWhenTargetIsSeptemberThenClampsToThirty(): void
    {
        /** @Given the last day of August */
        $date = LocalDate::of(year: 2026, month: 8, day: 31);

        /** @When adding one month to reach September */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the last day of September */
        self::assertSame('2026-09-30', $shifted->toIso8601());
    }

    public function testPlusYearsWhenBelowMinimumYearThenInvalidLocalDate(): void
    {
        /** @Given a date on the minimum supported year */
        $date = LocalDate::of(year: 1, month: 5, day: 15);

        /** @Then an exception indicating an out-of-range shift should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting one year crosses below the minimum year */
        $date->plusYears(years: -1);
    }

    #[DataProvider('addedDaysOutOfRangeDataProvider')]
    public function testPlusDaysWhenResultIsOutOfRangeThenInvalidLocalDate(int $days, string $value): void
    {
        /** @Given a date */
        $date = LocalDate::fromString(value: $value);

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When shifting the date past the supported range */
        $date->plusDays(days: $days);
    }

    #[DataProvider('dayBeginningsDataProvider')]
    public function testStartOfDayWhenZoneGivenThenReturnsTheFirstMidnight(
        string $date,
        string $zone,
        string $expected
    ): void {
        /** @Given a civil date and the zone it is read in */
        $localDate = LocalDate::fromString(value: $date);

        /** @When its first moment is asked for in that zone */
        $instant = $localDate->startOfDay(zone: Timezone::from(identifier: $zone));

        /** @Then the instant is the midnight that begins the date */
        self::assertSame($expected, $instant->toIso8601());
    }

    public function testInstantToLocalDateWhenLastSecondOfRangeThenLastDate(): void
    {
        /** @Given an Instant at the last second of the supported range */
        $instant = Instant::fromString(value: '9999-12-31T23:59:59+00:00');

        /** @When projecting into UTC */
        $localDate = $instant->toLocalDate(zone: Timezone::utc());

        /** @Then the date is the last supported one */
        self::assertSame('9999-12-31', $localDate->toIso8601());
    }

    #[DataProvider('subtractedDaysOutOfRangeDataProvider')]
    public function testMinusDaysWhenResultIsOutOfRangeThenInvalidLocalDate(int $days, string $value): void
    {
        /** @Given a date */
        $date = LocalDate::fromString(value: $value);

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When shifting the date past the supported range */
        $date->minusDays(days: $days);
    }

    public function testPlusYearsWhenExceedsMaximumYearThenInvalidLocalDate(): void
    {
        /** @Given a date on the maximum supported year */
        $date = LocalDate::of(year: 9999, month: 5, day: 15);

        /** @Then an exception indicating an out-of-range shift should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding one year crosses above the maximum year */
        $date->plusYears(years: 1);
    }

    public function testToIso8601WhenYearBoundaryThenReturnsFormattedString(): void
    {
        /** @Given a LocalDate for the first day of a new year */
        $date = LocalDate::of(year: 2027, month: 1, day: 1);

        /** @When converting to ISO 8601 */
        $iso = $date->toIso8601();

        /** @Then the output reflects the new year */
        self::assertSame('2027-01-01', $iso);
    }

    public function testPlusMonthsWhenTargetIsLeapFebruaryThenClampsToLeapDay(): void
    {
        /** @Given the last day of January in a leap year */
        $date = LocalDate::of(year: 2028, month: 1, day: 31);

        /** @When adding one month to reach February of the leap year */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the leap day */
        self::assertSame('2028-02-29', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenTargetMonthIsShorterThenClampsToLastDay(): void
    {
        /** @Given the last day of a 31-day month */
        $date = LocalDate::of(year: 2026, month: 1, day: 31);

        /** @When adding one month to reach a 28-day month */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the last day of the target month */
        self::assertSame('2026-02-28', $shifted->toIso8601());
    }

    public function testPlusYearsWhenArgumentIsIntegerMaxThenInvalidLocalDate(): void
    {
        /** @Given a date at a known moment */
        $date = LocalDate::of(year: 2026, month: 5, day: 15);

        /** @Then an out-of-range shift is raised instead of an arithmetic overflow */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding the maximum integer number of years */
        $date->plusYears(years: PHP_INT_MAX);
    }

    public function testMinusMonthsWhenTargetMonthIsShorterThenClampsToLastDay(): void
    {
        /** @Given the last day of a 31-day month */
        $date = LocalDate::of(year: 2026, month: 3, day: 31);

        /** @When subtracting one month to reach a 28-day month */
        $shifted = $date->minusMonths(months: 1);

        /** @Then the day is clamped to the last day of the target month */
        self::assertSame('2026-02-28', $shifted->toIso8601());
    }

    public function testMinusYearsWhenArgumentIsIntegerMinThenInvalidLocalDate(): void
    {
        /** @Given a date */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting the lowest integer of years */
        $date->minusYears(years: PHP_INT_MIN);
    }

    public function testPlusDaysWhenFollowedByMinusDaysThenReturnsOriginalDate(): void
    {
        /** @Given a LocalDate */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @When adding 10 days and then subtracting 10 days */
        $shifted = $date->plusDays(days: 10)->minusDays(days: 10);

        /** @Then the result is the original date */
        self::assertSame($date->toIso8601(), $shifted->toIso8601());
    }

    public function testPlusMonthsWhenArgumentIsIntegerMaxThenInvalidLocalDate(): void
    {
        /** @Given a date at a known moment */
        $date = LocalDate::of(year: 2026, month: 5, day: 15);

        /** @Then an out-of-range shift is raised instead of an arithmetic overflow */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding the maximum integer number of months */
        $date->plusMonths(months: PHP_INT_MAX);
    }

    public function testTodayWhenZonesNeverShareADateThenDateIsTheOneOfTheZone(): void
    {
        /** @Given today in Pago Pago, twenty-five hours behind Kiritimati */
        $dateInPagoPago = LocalDate::today(zone: Timezone::from(identifier: 'Pacific/Pago_Pago'));

        /** @When getting today's local date in Kiritimati */
        $dateInKiritimati = LocalDate::today(zone: Timezone::from(identifier: 'Pacific/Kiritimati'));

        /** @Then the date in Kiritimati is always the later one */
        self::assertTrue($dateInKiritimati->isAfter(other: $dateInPagoPago));
    }

    public function testInstantToLocalDateWhenInUtcThenRoundTripsThroughIso8601(): void
    {
        /** @Given an Instant at a known UTC moment */
        $instant = Instant::fromString(value: '2026-05-23T12:00:00+00:00');

        /** @When projecting into UTC */
        $localDate = $instant->toLocalDate(zone: Timezone::utc());

        /** @Then the ISO 8601 string can be parsed back to the same date */
        self::assertSame($localDate->toIso8601(), LocalDate::fromString(value: $localDate->toIso8601())->toIso8601());
    }

    public function testMinusMonthsWhenArgumentIsIntegerMinThenInvalidLocalDate(): void
    {
        /** @Given a date */
        $date = LocalDate::of(year: 2026, month: 5, day: 23);

        /** @Then an exception indicating that the shift is out of range should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting the lowest integer of months */
        $date->minusMonths(months: PHP_INT_MIN);
    }

    public function testPlusDaysWhenSpanningTheWholeRangeThenLandsOnTheLastDate(): void
    {
        /** @Given the first supported date */
        $date = LocalDate::of(year: 1, month: 1, day: 1);

        /** @When adding every day of the supported range */
        $shifted = $date->plusDays(days: 3652058);

        /** @Then the last supported date is returned */
        self::assertSame('9999-12-31', $shifted->toIso8601());

        /** @And subtracting the same days returns to the first */
        self::assertSame('0001-01-01', $shifted->minusDays(days: 3652058)->toIso8601());
    }

    public function testPlusMonthsWhenFollowedByMinusMonthsThenIsNotAssociative(): void
    {
        /** @Given the last day of a 31-day month */
        $date = LocalDate::of(year: 2026, month: 1, day: 31);

        /** @When adding one month and then subtracting one month */
        $shifted = $date->plusMonths(months: 1)->minusMonths(months: 1);

        /** @Then the clamped day is not restored, so the operation is not associative */
        self::assertSame('2026-01-28', $shifted->toIso8601());
    }

    public function testPlusMonthsWhenTargetMonthHasThirtyDaysThenClampsToThirty(): void
    {
        /** @Given the last day of a 31-day month */
        $date = LocalDate::of(year: 2026, month: 1, day: 31);

        /** @When adding three months to reach a 30-day month */
        $shifted = $date->plusMonths(months: 3);

        /** @Then the day is clamped to the last day of the target month */
        self::assertSame('2026-04-30', $shifted->toIso8601());
    }

    public function testMinusMonthsWhenResultBelowMinimumYearThenInvalidLocalDate(): void
    {
        /** @Given the first day of the minimum supported year */
        $date = LocalDate::of(year: 1, month: 1, day: 1);

        /** @Then an exception indicating an out-of-range shift should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When subtracting one month crosses below the minimum year */
        $date->minusMonths(months: 1);
    }

    public function testPlusMonthsWhenResultExceedsMaximumYearThenInvalidLocalDate(): void
    {
        /** @Given the last month of the maximum supported year */
        $date = LocalDate::of(year: 9999, month: 12, day: 1);

        /** @Then an exception indicating an out-of-range shift should be thrown */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The shifted date falls outside the supported range 0001 to 9999.');

        /** @When adding one month crosses above the maximum year */
        $date->plusMonths(months: 1);
    }

    public function testPlusMonthsWhenTargetIsCommonCenturyThenClampsToTwentyEight(): void
    {
        /** @Given the last day of January in a common century year */
        $date = LocalDate::of(year: 1900, month: 1, day: 31);

        /** @When adding one month to reach February of the non-leap century year */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the last day of February */
        self::assertSame('1900-02-28', $shifted->toIso8601());
    }

    public function testComparisonWhenSameDateBuiltApartThenNeitherPrecedesTheOther(): void
    {
        /** @Given the same date reached by parsing and by shifting */
        $one = LocalDate::fromString(value: '2026-02-17');
        $other = LocalDate::fromString(value: '2026-02-16')->plusDays(days: 1);

        /** @Then the ordering depends on the date alone, never on when each was built */
        self::assertFalse($one->isAfter(other: $other));
        self::assertFalse($one->isBefore(other: $other));
        self::assertTrue($one->isAfterOrEqual(other: $other));
        self::assertTrue($one->isBeforeOrEqual(other: $other));
    }

    public function testFromStringWhenTextHasUnprintableBytesThenMessageEscapesThem(): void
    {
        /** @Given a date followed by a newline */
        $value = "2026-05-23\n";

        /** @Then the message of the exception should carry the newline escaped */
        $this->expectException(InvalidLocalDate::class);
        $this->expectExceptionMessage('The value <2026-05-23\n> is not a valid local date.');

        /** @When trying to create a LocalDate from it */
        LocalDate::fromString(value: $value);
    }

    public function testPlusMonthsWhenTargetIsFourHundredYearLeapThenClampsToLeapDay(): void
    {
        /** @Given the last day of January in a year divisible by four hundred */
        $date = LocalDate::of(year: 2000, month: 1, day: 31);

        /** @When adding one month to reach February of the leap century year */
        $shifted = $date->plusMonths(months: 1);

        /** @Then the day is clamped to the leap day */
        self::assertSame('2000-02-29', $shifted->toIso8601());
    }

    #[DataProvider('civilDateTimeDataProvider')]
    public function testAtTimeWhenCivilValuesGivenThenAnchorsThemToTheTimelineOfTheZone(
        string $date,
        int $hour,
        int $minute,
        string $zone,
        string $expected
    ): void {
        /** @Given a civil date, a civil time, and the timezone they are read in */

        /** @When the date is combined with the time in that zone */
        $instant = LocalDate::fromString(value: $date)->atTime(
            time: TimeOfDay::from(hour: $hour, minute: $minute),
            zone: Timezone::from(identifier: $zone)
        );

        /** @Then the resulting instant is the one those civil values denote */
        self::assertSame($expected, $instant->toIso8601());
    }

    #[DataProvider('repeatedCivilTimeDataProvider')]
    public function testAtTimeWhenCivilTimeHappensTwiceThenTheEarlierOccurrenceIsReturned(
        string $date,
        int $hour,
        int $minute,
        string $zone,
        string $expected
    ): void {
        /** @Given a civil date and time that the clocks of the timezone show twice */

        /** @When the date is combined with the time in that zone */
        $instant = LocalDate::fromString(value: $date)->atTime(
            time: TimeOfDay::from(hour: $hour, minute: $minute),
            zone: Timezone::from(identifier: $zone)
        );

        /** @Then the resulting instant is the earlier of the two occurrences */
        self::assertSame($expected, $instant->toIso8601());
    }

    public function testAtTimeWhenCivilTimeFallsInTheSpringForwardGapThenItResolvesForward(): void
    {
        /** @Given the New York day when clocks jump from 02:00 straight to 03:00 */
        $springForward = LocalDate::of(year: 2026, month: 3, day: 8);

        /** @And the civil time 02:30, which does not exist on that day */
        $newYork = Timezone::from(identifier: 'America/New_York');
        $insideTheGap = $springForward->atTime(time: TimeOfDay::from(hour: 2, minute: 30), zone: $newYork);

        /** @When the first civil time after the gap is anchored in the same zone */
        $afterTheGap = $springForward->atTime(time: TimeOfDay::from(hour: 3, minute: 30), zone: $newYork);

        /** @Then the nonexistent time lands on the same instant as the time right after the gap */
        self::assertSame($afterTheGap->toIso8601(), $insideTheGap->toIso8601());
        self::assertSame('2026-03-08T07:30:00+00:00', $insideTheGap->toIso8601());
    }

    public function testAtTimeWhenTheInstantIsReadBackInTheSameZoneThenTheCivilDateSurvives(): void
    {
        /** @Given a civil date anchored at a time whose UTC day differs from the local one */
        $saoPaulo = Timezone::from(identifier: 'America/Sao_Paulo');
        $date = LocalDate::of(year: 2026, month: 6, day: 15);

        /** @When the resulting instant is read back as a local date in the same zone */
        $roundTripped = $date->atTime(time: TimeOfDay::from(hour: 22, minute: 0), zone: $saoPaulo)
            ->toLocalDate(zone: $saoPaulo);

        /** @Then the civil date survives the round trip */
        self::assertSame($date->toIso8601(), $roundTripped->toIso8601());
    }

    public function testInstantToLocalDateWhenJustPastMidnightUtcInWestZoneThenPreviousDate(): void
    {
        /** @Given an Instant at 00:30 UTC on 2026-02-18 */
        $instant = Instant::fromString(value: '2026-02-18T00:30:00+00:00');

        /** @When projecting into America/New_York (UTC-5 in February) */
        $localDate = $instant->toLocalDate(zone: Timezone::from(identifier: 'America/New_York'));

        /** @Then the local date is the previous day relative to UTC */
        self::assertSame('2026-02-17', $localDate->toIso8601());
    }

    public function testAtTimeWhenCivilTimeFallsInTheFallBackOverlapThenItResolvesToTheEarlierOccurrence(): void
    {
        /** @Given the New York day when 01:30 happens twice, first on -04:00 and then on -05:00 */
        $newYork = Timezone::from(identifier: 'America/New_York');

        /** @When the ambiguous civil time is anchored in that zone */
        $ambiguous = LocalDate::of(year: 2026, month: 11, day: 1)
            ->atTime(time: TimeOfDay::from(hour: 1, minute: 30), zone: $newYork);

        /** @Then it lands on the earlier of the two, the one still on the pre-transition offset */
        self::assertSame('2026-11-01T05:30:00+00:00', $ambiguous->toIso8601());
    }

    public static function earlyYearsDataProvider(): array
    {
        return [
            'Year 0001' => ['year' => 1, 'nextDate' => '0002-01-01', 'dayOfWeek' => DayOfWeek::Monday],
            'Year 0069' => ['year' => 69, 'nextDate' => '0070-01-01', 'dayOfWeek' => DayOfWeek::Tuesday],
            'Year 0100' => ['year' => 100, 'nextDate' => '0101-01-01', 'dayOfWeek' => DayOfWeek::Friday],
            'Year 0101' => ['year' => 101, 'nextDate' => '0102-01-01', 'dayOfWeek' => DayOfWeek::Saturday]
        ];
    }

    public static function countedDaysDataProvider(): array
    {
        return [
            'Same day'                  => ['from' => '2026-05-23', 'to' => '2026-05-23', 'expected' => 0],
            'Earlier date'              => ['from' => '2026-03-01', 'to' => '2026-02-01', 'expected' => -28],
            'Leap February'             => ['from' => '2028-02-01', 'to' => '2028-03-01', 'expected' => 29],
            'First to last date'        => ['from' => '0001-01-01', 'to' => '9999-12-31', 'expected' => 3652058],
            'Last to first date'        => ['from' => '9999-12-31', 'to' => '0001-01-01', 'expected' => -3652058],
            'Next day over a month end' => ['from' => '2026-04-30', 'to' => '2026-05-01', 'expected' => 1]
        ];
    }

    public static function civilDateTimeDataProvider(): array
    {
        return [
            'UTC anchors the civil values unchanged'  => [
                'date'     => '2026-02-17',
                'hour'     => 10,
                'minute'   => 30,
                'zone'     => 'UTC',
                'expected' => '2026-02-17T10:30:00+00:00'
            ],
            'Zone behind UTC shifts the instant late' => [
                'date'     => '2026-02-17',
                'hour'     => 10,
                'minute'   => 30,
                'zone'     => 'America/Sao_Paulo',
                'expected' => '2026-02-17T13:30:00+00:00'
            ],
            'Local midnight is not UTC midnight'      => [
                'date'     => '2026-06-15',
                'hour'     => 0,
                'minute'   => 0,
                'zone'     => 'America/Sao_Paulo',
                'expected' => '2026-06-15T03:00:00+00:00'
            ],
            'Zone ahead of UTC shifts it early'       => [
                'date'     => '2026-02-17',
                'hour'     => 10,
                'minute'   => 30,
                'zone'     => 'Europe/Lisbon',
                'expected' => '2026-02-17T10:30:00+00:00'
            ],
            'Standard time before the spring jump'    => [
                'date'     => '2026-03-08',
                'hour'     => 1,
                'minute'   => 30,
                'zone'     => 'America/New_York',
                'expected' => '2026-03-08T06:30:00+00:00'
            ],
            'Zone without daylight saving'            => [
                'date'     => '2027-06-15',
                'hour'     => 10,
                'minute'   => 30,
                'zone'     => 'Asia/Tokyo',
                'expected' => '2027-06-15T01:30:00+00:00'
            ],
            'Gap of a zone ahead of UTC'              => [
                'date'     => '2027-03-28',
                'hour'     => 2,
                'minute'   => 30,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-03-28T01:30:00+00:00'
            ],
            'Last minute before a one hour overlap'   => [
                'date'     => '2027-10-31',
                'hour'     => 1,
                'minute'   => 59,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-10-30T23:59:00+00:00'
            ],
            'First minute after a one hour overlap'   => [
                'date'     => '2027-10-31',
                'hour'     => 3,
                'minute'   => 0,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-10-31T02:00:00+00:00'
            ],
            'First minute after a western overlap'    => [
                'date'     => '2027-11-07',
                'hour'     => 2,
                'minute'   => 0,
                'zone'     => 'America/New_York',
                'expected' => '2027-11-07T07:00:00+00:00'
            ],
            'Last minute before a half hour overlap'  => [
                'date'     => '2027-04-04',
                'hour'     => 1,
                'minute'   => 29,
                'zone'     => 'Australia/Lord_Howe',
                'expected' => '2027-04-03T14:29:00+00:00'
            ],
            'First minute after a half hour overlap'  => [
                'date'     => '2027-04-04',
                'hour'     => 2,
                'minute'   => 0,
                'zone'     => 'Australia/Lord_Howe',
                'expected' => '2027-04-03T15:30:00+00:00'
            ],
            'First minute after an offset change'     => [
                'date'     => '2004-06-01',
                'hour'     => 0,
                'minute'   => 0,
                'zone'     => 'America/Argentina/Catamarca',
                'expected' => '2004-06-01T04:00:00+00:00'
            ],
            'Gap that also changes the standard time' => [
                'date'     => '2007-03-11',
                'hour'     => 3,
                'minute'   => 30,
                'zone'     => 'America/Indiana/Winamac',
                'expected' => '2007-03-11T09:30:00+00:00'
            ],
            'Last minute before a repeated day'       => [
                'date'     => '1892-07-03',
                'hour'     => 23,
                'minute'   => 59,
                'zone'     => 'Pacific/Apia',
                'expected' => '1892-07-03T11:25:56+00:00'
            ],
            'First minute after a repeated day'       => [
                'date'     => '1892-07-05',
                'hour'     => 0,
                'minute'   => 0,
                'zone'     => 'Pacific/Apia',
                'expected' => '1892-07-05T11:26:56+00:00'
            ],
            'First supported date'                    => [
                'date'     => '0001-01-01',
                'hour'     => 0,
                'minute'   => 0,
                'zone'     => 'Europe/Berlin',
                'expected' => '0000-12-31T23:06:32+00:00'
            ],
            'Last supported date'                     => [
                'date'     => '9999-12-31',
                'hour'     => 23,
                'minute'   => 59,
                'zone'     => 'Europe/Berlin',
                'expected' => '9999-12-31T22:59:00+00:00'
            ]
        ];
    }

    public static function dayBeginningsDataProvider(): array
    {
        return [
            'Midnight in UTC'                     => [
                'date'     => '2026-02-17',
                'zone'     => 'UTC',
                'expected' => '2026-02-17T00:00:00+00:00'
            ],
            'Midnight of a zone behind UTC'       => [
                'date'     => '2026-02-17',
                'zone'     => 'America/New_York',
                'expected' => '2026-02-17T05:00:00+00:00'
            ],
            'Midnight skipped by the clocks'      => [
                'date'     => '2018-11-04',
                'zone'     => 'America/Sao_Paulo',
                'expected' => '2018-11-04T03:00:00+00:00'
            ],
            'Midnight that happens twice'         => [
                'date'     => '2026-11-01',
                'zone'     => 'America/Havana',
                'expected' => '2026-11-01T04:00:00+00:00'
            ],
            'Midnight one minute before a repeat' => [
                'date'     => '2010-11-07',
                'zone'     => 'America/St_Johns',
                'expected' => '2010-11-07T02:30:00+00:00'
            ]
        ];
    }

    public static function invalidStringsDataProvider(): array
    {
        return [
            'Empty string'                     => ['value' => ''],
            'Plain text'                       => ['value' => 'garbage'],
            'Invalid month'                    => ['value' => '2026-13-01'],
            'Invalid day for month'            => ['value' => '2026-02-30'],
            'Wrong separator'                  => ['value' => '2026/05/23'],
            'Missing separators'               => ['value' => '20260523'],
            'Year zero'                        => ['value' => '0000-01-01'],
            'Single-digit month'               => ['value' => '2026-5-23'],
            'Single-digit day'                 => ['value' => '2026-05-3'],
            'Full datetime string'             => ['value' => '2026-05-23T00:00:00+00:00'],
            'Date with trailing whitespace'    => ['value' => '2026-05-23 '],
            'Date with leading whitespace'     => ['value' => ' 2026-05-23']
        ];
    }

    public static function repeatedCivilTimeDataProvider(): array
    {
        return [
            'America/New_York'                         => [
                'date'     => '2027-11-07',
                'hour'     => 1,
                'minute'   => 33,
                'zone'     => 'America/New_York',
                'expected' => '2027-11-07T05:33:00+00:00'
            ],
            'America/Santiago'                         => [
                'date'     => '2027-04-03',
                'hour'     => 23,
                'minute'   => 30,
                'zone'     => 'America/Santiago',
                'expected' => '2027-04-04T02:30:00+00:00'
            ],
            'America/Sao_Paulo'                        => [
                'date'     => '2018-02-17',
                'hour'     => 23,
                'minute'   => 30,
                'zone'     => 'America/Sao_Paulo',
                'expected' => '2018-02-18T01:30:00+00:00'
            ],
            'Atlantic/Azores'                          => [
                'date'     => '2027-10-31',
                'hour'     => 0,
                'minute'   => 30,
                'zone'     => 'Atlantic/Azores',
                'expected' => '2027-10-31T00:30:00+00:00'
            ],
            'Europe/Berlin'                            => [
                'date'     => '2027-10-31',
                'hour'     => 2,
                'minute'   => 33,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-10-31T00:33:00+00:00'
            ],
            'Europe/London'                            => [
                'date'     => '2027-10-31',
                'hour'     => 1,
                'minute'   => 33,
                'zone'     => 'Europe/London',
                'expected' => '2027-10-31T00:33:00+00:00'
            ],
            'Australia/Sydney'                         => [
                'date'     => '2027-04-04',
                'hour'     => 2,
                'minute'   => 30,
                'zone'     => 'Australia/Sydney',
                'expected' => '2027-04-03T15:30:00+00:00'
            ],
            'First repeated minute of one hour'        => [
                'date'     => '2027-10-31',
                'hour'     => 2,
                'minute'   => 0,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-10-31T00:00:00+00:00'
            ],
            'Last repeated minute of one hour'         => [
                'date'     => '2027-10-31',
                'hour'     => 2,
                'minute'   => 59,
                'zone'     => 'Europe/Berlin',
                'expected' => '2027-10-31T00:59:00+00:00'
            ],
            'First repeated minute of half an hour'    => [
                'date'     => '2027-04-04',
                'hour'     => 1,
                'minute'   => 30,
                'zone'     => 'Australia/Lord_Howe',
                'expected' => '2027-04-03T14:30:00+00:00'
            ],
            'Last repeated minute of half an hour'     => [
                'date'     => '2027-04-04',
                'hour'     => 1,
                'minute'   => 59,
                'zone'     => 'Australia/Lord_Howe',
                'expected' => '2027-04-03T14:59:00+00:00'
            ],
            'Standard offset change'                   => [
                'date'     => '2015-08-14',
                'hour'     => 23,
                'minute'   => 30,
                'zone'     => 'Asia/Pyongyang',
                'expected' => '2015-08-14T14:30:00+00:00'
            ],
            'Change from one standard time to another' => [
                'date'     => '1979-10-25',
                'hour'     => 23,
                'minute'   => 0,
                'zone'     => 'Africa/Algiers',
                'expected' => '1979-10-25T22:00:00+00:00'
            ],
            'Date line change of twenty-three hours'   => [
                'date'     => '1969-09-30',
                'hour'     => 12,
                'minute'   => 0,
                'zone'     => 'Pacific/Kwajalein',
                'expected' => '1969-09-30T01:00:00+00:00'
            ],
            'First minute of a repeated day'           => [
                'date'     => '1892-07-04',
                'hour'     => 0,
                'minute'   => 0,
                'zone'     => 'Pacific/Apia',
                'expected' => '1892-07-03T11:26:56+00:00'
            ],
            'Last minute of a repeated day'            => [
                'date'     => '1892-07-04',
                'hour'     => 23,
                'minute'   => 59,
                'zone'     => 'Pacific/Apia',
                'expected' => '1892-07-04T11:25:56+00:00'
            ],
            'Beyond the explicit transitions, north'   => [
                'date'     => '2050-10-30',
                'hour'     => 2,
                'minute'   => 30,
                'zone'     => 'Europe/Berlin',
                'expected' => '2050-10-30T00:30:00+00:00'
            ],
            'Beyond the explicit transitions, south'   => [
                'date'     => '2050-04-03',
                'hour'     => 2,
                'minute'   => 30,
                'zone'     => 'Australia/Sydney',
                'expected' => '2050-04-02T15:30:00+00:00'
            ],
            'Close to the last supported year'         => [
                'date'     => '9998-10-25',
                'hour'     => 2,
                'minute'   => 30,
                'zone'     => 'Europe/Berlin',
                'expected' => '9998-10-25T00:30:00+00:00'
            ]
        ];
    }

    public static function addedDaysOutOfRangeDataProvider(): array
    {
        return [
            'Lowest integer'               => ['days' => PHP_INT_MIN, 'value' => '2026-05-23'],
            'Highest integer'              => ['days' => PHP_INT_MAX, 'value' => '2026-05-23'],
            'Ten thousand years'           => ['days' => 3652500, 'value' => '2026-05-23'],
            'Day before the first date'    => ['days' => -1, 'value' => '0001-01-01'],
            'Next day after the last date' => ['days' => 1, 'value' => '9999-12-31']
        ];
    }

    public static function subtractedDaysOutOfRangeDataProvider(): array
    {
        return [
            'Lowest integer'               => ['days' => PHP_INT_MIN, 'value' => '2026-05-23'],
            'Highest integer'              => ['days' => PHP_INT_MAX, 'value' => '2026-05-23'],
            'Day before the first date'    => ['days' => 1, 'value' => '0001-01-01'],
            'Next day after the last date' => ['days' => -1, 'value' => '9999-12-31']
        ];
    }
}
