<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Time\Models\Appointment;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Elapsed;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\Period;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final class JsonTest extends TestCase
{
    public function testJsonEncodeWhenValuesAreNestedThenMatchesTheMapper(): void
    {
        /** @Given an instant with a fraction of a second */
        $bookedAt = Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00');

        /** @And an appointment carrying every value of the library */
        $appointment = new Appointment(
            date: LocalDate::of(year: 2026, month: 2, day: 18),
            time: TimeOfDay::from(hour: 8, minute: 30),
            zone: Timezone::from(identifier: 'America/Sao_Paulo'),
            period: Period::startingAt(from: $bookedAt, duration: Duration::fromHours(hours: 1)),
            weekday: DayOfWeek::Wednesday,
            bookedAt: $bookedAt,
            duration: Duration::fromMinutes(minutes: 90),
            searchTime: Elapsed::fromNanoseconds(nanoseconds: 1500),
            acceptedZones: Timezones::fromStrings('UTC', 'Asia/Tokyo')
        );

        /** @When encoding it with json_encode */
        $json = json_encode($appointment, (JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        /** @Then each value is written in its scalar or structured form */
        self::assertSame(
            [
                'date'          => '2026-02-18',
                'time'          => ['hour' => 8, 'minute' => 30],
                'zone'          => 'America/Sao_Paulo',
                'period'        => ['from' => '2026-02-17T10:30:00+00:00', 'to' => '2026-02-17T11:30:00+00:00'],
                'weekday'       => 3,
                'bookedAt'      => '2026-02-17T10:30:00+00:00',
                'duration'      => 5400,
                'searchTime'    => 1500,
                'acceptedZones' => ['timezones' => ['UTC', 'Asia/Tokyo']]
            ],
            json_decode($json, true)
        );

        /** @And the mapper writes the same */
        self::assertSame(json_decode($json, true), Mapper::create()->toArray(source: $appointment));
    }
}
