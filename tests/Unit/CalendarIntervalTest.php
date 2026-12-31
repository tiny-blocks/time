<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use DateInterval;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\CalendarInterval;

final class CalendarIntervalTest extends TestCase
{
    #[DataProvider('weekdayIntervalDataProvider')]
    public function testToStringWhenIntervalDependsOnTheWeekdayThenItsTextIsKept(string $text): void
    {
        /** @Given an interval whose length depends on the day of the week */
        $interval = CalendarInterval::fromDateInterval(interval: DateInterval::createFromDateString($text));

        /** @When it is written as text */
        $written = $interval->toString();

        /** @Then its own text is kept, because no duration is equal to it */
        self::assertSame($text, $written);
    }

    #[DataProvider('dateIntervalDataProvider')]
    public function testToStringWhenNativeIntervalGivenThenWritesAnIso8601Duration(
        DateInterval $interval,
        string $expected
    ): void {
        /** @Given a calendar interval from a native one */
        $calendarInterval = CalendarInterval::fromDateInterval(interval: $interval);

        /** @When it is written as text */
        $written = $calendarInterval->toString();

        /** @Then it is an ISO 8601 duration */
        self::assertSame($expected, $written);
    }

    public static function dateIntervalDataProvider(): array
    {
        $start = new DateTimeImmutable('2026-01-31T10:00:00+00:00');
        $extended = $start->diff(new DateTimeImmutable('2026-02-01T10:00:00+00:00'));
        $extended->d = 5;

        return [
            'Zero'                   => ['interval' => new DateInterval('PT0S'), 'expected' => 'PT0S'],
            'Only days'              => ['interval' => new DateInterval('P10D'), 'expected' => 'P10D'],
            'Only hours'             => ['interval' => new DateInterval('PT20H'), 'expected' => 'PT20H'],
            'Changed difference'     => ['interval' => $extended, 'expected' => 'P5D'],
            'Every unit'             => [
                'interval' => new DateInterval('P1Y2M3DT4H5M6S'),
                'expected' => 'P1Y2M3DT4H5M6S'
            ],
            'Only seconds'           => ['interval' => new DateInterval('PT30S'), 'expected' => 'PT30S'],
            'Months and minutes'     => ['interval' => new DateInterval('P1MT1M'), 'expected' => 'P1MT1M'],
            'Months from a text'     => [
                'interval' => DateInterval::createFromDateString('2 months'),
                'expected' => 'P2M'
            ],
            'Negative from a text'   => [
                'interval' => DateInterval::createFromDateString('-1 second -500 msec'),
                'expected' => 'PT-1.5S'
            ],
            'Difference of days'     => [
                'interval' => $start->diff(new DateTimeImmutable('2026-02-01T11:00:00.000250+00:00')),
                'expected' => 'P1DT1H0.00025S'
            ],
            'Difference of years'    => [
                'interval' => $start->diff(new DateTimeImmutable('2028-01-31T10:00:00+00:00')),
                'expected' => 'P730D'
            ],
            'Difference of months'   => [
                'interval' => $start->diff(new DateTimeImmutable('2026-03-31T10:00:00+00:00')),
                'expected' => 'P59D'
            ],
            'Difference to the past' => [
                'interval' => $start->diff(new DateTimeImmutable('2026-01-30T09:59:59.500000+00:00')),
                'expected' => '-P1DT0.5S'
            ]
        ];
    }

    public static function weekdayIntervalDataProvider(): array
    {
        return [
            'A day of the week' => ['text' => 'next Monday'],
            'Working days'      => ['text' => '2 weekdays'],
            'Next week'         => ['text' => 'next week']
        ];
    }
}
