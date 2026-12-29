<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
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
    #[DataProvider('writtenForms')]
    public function testToJsonThenGivesTheTextJsonEncodeWrites(
        string $expected,
        Duration|Elapsed|Instant|LocalDate|Period|TimeOfDay|Timezone|Timezones $value
    ): void {
        /** @Given a value of the library */
        /** @When converting it to JSON */
        $json = $value->toJson();

        /** @Then it is written in its scalar or structured form */
        self::assertSame($expected, $json);

        /** @And json_encode writes the same */
        self::assertSame(json_encode($value), $json);

        /** @And it gives json_encode the same content, with the structures as arrays */
        self::assertSame(json_decode($json, true), $value->jsonSerialize());
    }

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

    public static function writtenForms(): array
    {
        $from = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

        return [
            'Period'    => [
                '{"from":"2026-02-17T10:00:00+00:00","to":"2026-02-17T11:00:00+00:00"}',
                Period::startingAt(from: $from, duration: Duration::fromHours(hours: 1))
            ],
            'Elapsed'   => ['1500', Elapsed::fromNanoseconds(nanoseconds: 1500)],
            'Instant'   => ['"2026-02-17T10:00:00+00:00"', $from],
            'Duration'  => ['1800', Duration::fromMinutes(minutes: 30)],
            'Timezone'  => ['"Asia\/Tokyo"', Timezone::from(identifier: 'Asia/Tokyo')],
            'LocalDate' => ['"2026-02-17"', LocalDate::of(year: 2026, month: 2, day: 17)],
            'TimeOfDay' => ['{"hour":10,"minute":30}', TimeOfDay::from(hour: 10, minute: 30)],
            'Timezones' => ['{"timezones":["UTC","Asia\/Tokyo"]}', Timezones::fromStrings('UTC', 'Asia/Tokyo')]
        ];
    }
}
