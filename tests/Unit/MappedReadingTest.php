<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Time\Models\Appointment;
use Test\TinyBlocks\Time\Models\Rental;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Elapsed;
use TinyBlocks\Time\Exceptions\InvalidPeriod;
use TinyBlocks\Time\Exceptions\InvalidSeconds;
use TinyBlocks\Time\Exceptions\InvalidTimeOfDay;
use TinyBlocks\Time\Exceptions\InvalidTimezone;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\Period;
use TinyBlocks\Time\Precision;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final class MappedReadingTest extends TestCase
{
    #[DataProvider('acceptedSourcesDataProvider')]
    public function testToObjectWhenSourceIsNotTheWrittenFormThenItIsStillRead(array $source, object $expected): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a value is read from another form that fits its properties */
        $value = $mapper->toObject(type: $expected::class, source: $source);

        /** @Then it equals the one its factory creates */
        self::assertEquals($expected, $value);
    }

    #[DataProvider('writtenValuesDataProvider')]
    public function testToObjectWhenSourceIsTheWrittenFormThenTheValueIsReadBack(array $written, object $value): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @When the written form is read and written again */
        $actual = $mapper->toArray(source: $mapper->toObject(type: $value::class, source: $written));

        /** @Then nothing is lost */
        self::assertSame($written, $actual);

        /** @And it is the form of the original value */
        self::assertSame($written, $mapper->toArray(source: $value));
    }

    public function testToObjectWhenEveryValueIsNestedThenTheWrittenFormIsReadBack(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an instant */
        $bookedAt = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

        /** @And the written form of an appointment carrying every value of the library */
        $written = $mapper->toArray(source: new Appointment(
            date: LocalDate::of(year: 2026, month: 2, day: 18),
            time: TimeOfDay::from(hour: 8, minute: 30),
            zone: Timezone::from(identifier: 'America/Sao_Paulo'),
            period: Period::startingAt(from: $bookedAt, duration: Duration::fromHours(hours: 1)),
            weekday: DayOfWeek::Wednesday,
            bookedAt: $bookedAt,
            duration: Duration::fromMinutes(minutes: 90),
            searchTime: Elapsed::fromNanoseconds(nanoseconds: 1500),
            acceptedZones: Timezones::fromStrings('UTC', 'Asia/Tokyo')
        ));

        /** @When the appointment is read back */
        $appointment = $mapper->toObject(type: Appointment::class, source: $written);

        /** @Then it is written the same */
        self::assertSame($written, $mapper->toArray(source: $appointment));

        /** @And its timezones are searchable */
        self::assertTrue($appointment->acceptedZones->contains(iana: 'Asia/Tokyo'));
    }

    #[DataProvider('preservedValuesDataProvider')]
    public function testToObjectWhenMicrosecondsArePreservedThenTheValueIsReadBack(array $written, object $value): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @And a configuration that keeps the microseconds */
        $configuration = Configuration::default()->preservingMicroseconds();

        /** @When the written form is read and written again */
        $actual = $mapper->toArray(
            source: $mapper->toObject(type: $value::class, source: $written),
            configuration: $configuration
        );

        /** @Then nothing is lost */
        self::assertSame($written, $actual);

        /** @And it is the form of the original value */
        self::assertSame($written, $mapper->toArray(source: $value, configuration: $configuration));
    }

    #[DataProvider('incompleteSourcesDataProvider')]
    public function testToObjectWhenSourceIsIncompleteThenUnmappableSourceIsRaised(string $type, array $source): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an unmappable-source exception is raised */
        $this->expectException(UnmappableSource::class);

        /** @When the value is read */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToArrayWhenPeriodIsFlattenedIntoColumnsThenEachBoundIsAColumn(): void
    {
        /** @Given a mapper with a Layout on Rental */
        $mapper = Mapper::create()->withMapping(type: Rental::class, mapping: Layout::from(paths: []));

        /** @And the row of a rental */
        $row = ['periodFrom' => '2026-02-17T10:00:00+00:00', 'periodTo' => '2026-02-17T11:00:00+00:00'];

        /** @When the row is read and written again */
        $actual = $mapper->toArray(source: $mapper->toObject(type: Rental::class, source: $row));

        /** @Then the columns are the same */
        self::assertSame($row, $actual);
    }

    public function testToObjectWhenPeriodIsFlattenedIntoColumnsThenItsFactoryBuildsIt(): void
    {
        /** @Given a mapper with a Layout on Rental */
        $mapper = Mapper::create()->withMapping(type: Rental::class, mapping: Layout::from(paths: []));

        /** @And a row whose period ends before its start */
        $row = ['periodFrom' => '2026-02-17T11:00:00+00:00', 'periodTo' => '2026-02-17T10:00:00+00:00'];

        /** @Then an exception indicating that the start is not before the end is raised */
        $this->expectException(InvalidPeriod::class);

        /** @When the rental is read */
        $mapper->toObject(type: Rental::class, source: $row);
    }

    #[DataProvider('refusedSourcesDataProvider')]
    public function testToObjectWhenTheFactoryRefusesTheValuesThenItsExceptionIsRaised(
        string $type,
        array $source,
        string $exception,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then the exception of the factory is raised */
        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        /** @When the value is read */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToArrayWhenMicrosecondsArePreservedThenEachColumnOfAPeriodIsReadBack(): void
    {
        /** @Given a mapper with a Layout on Rental */
        $mapper = Mapper::create()->withMapping(type: Rental::class, mapping: Layout::from(paths: []));

        /** @And the row of a rental shorter than a second */
        $row = ['periodFrom' => '2026-02-17T10:00:00.100000+00:00', 'periodTo' => '2026-02-17T10:00:00.900000+00:00'];

        /** @When the row is read and written again with its microseconds */
        $actual = $mapper->toArray(
            source: $mapper->toObject(type: Rental::class, source: $row),
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the columns are the same */
        self::assertSame($row, $actual);
    }

    public function testToObjectWhenPeriodIsShorterThanASecondThenTheWrittenBoundsAreRefused(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a period whose bounds are written with the same text */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00.100000+00:00'),
            to: Instant::fromString(value: '2026-02-17T10:00:00.900000+00:00')
        );

        /** @Then an exception indicating that the start is not before the end is raised */
        $this->expectException(InvalidPeriod::class);

        /** @When the period is written and read back */
        $mapper->toObject(type: Period::class, source: $mapper->toArray(source: $period));
    }

    public function testToObjectWhenInstantsKeepTheirFractionThenAPeriodShorterThanASecondIsReadBack(): void
    {
        /** @Given a mapper that writes instants in microseconds */
        $mapper = Mapper::create()->withMapping(type: Instant::class, mapping: Codec::from(
            decode: static fn(string $value): Instant => Instant::fromString(value: $value),
            encode: static fn(Instant $instant): string => $instant->toIso8601(precision: Precision::Microseconds)
        ));

        /** @And a period shorter than a second */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:00:00.100000+00:00'),
            to: Instant::fromString(value: '2026-02-17T10:00:00.900000+00:00')
        );

        /** @When the period is written and read back */
        $rebuilt = $mapper->toObject(type: Period::class, source: $mapper->toArray(source: $period));

        /** @Then the rebuilt period equals the original */
        self::assertTrue($period->equals(other: $rebuilt));
    }

    public static function writtenValuesDataProvider(): array
    {
        return [
            'Period'          => [
                ['from' => '2026-02-17T10:00:00+00:00', 'to' => '2026-02-17T11:00:00+00:00'],
                Period::from(
                    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
                    to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
                )
            ],
            'Elapsed'         => [[1500], Elapsed::fromNanoseconds(nanoseconds: 1500)],
            'Instant'         => [
                ['2026-02-17T10:00:00+00:00'],
                Instant::fromString(value: '2026-02-17T10:00:00+00:00')
            ],
            'Duration'        => [[5400], Duration::fromMinutes(minutes: 90)],
            'Timezone'        => [['Asia/Tokyo'], Timezone::from(identifier: 'Asia/Tokyo')],
            'LocalDate'       => [['2026-02-17'], LocalDate::of(year: 2026, month: 2, day: 17)],
            'TimeOfDay'       => [['hour' => 8, 'minute' => 30], TimeOfDay::from(hour: 8, minute: 30)],
            'Timezones'       => [['timezones' => ['UTC', 'Asia/Tokyo']], Timezones::fromStrings('UTC', 'Asia/Tokyo')],
            'Empty timezones' => [['timezones' => []], Timezones::from()]
        ];
    }

    public static function refusedSourcesDataProvider(): array
    {
        return [
            'Reversed period'       => [
                Period::class,
                ['from' => '2026-02-17T11:00:00+00:00', 'to' => '2026-02-17T10:00:00+00:00'],
                InvalidPeriod::class,
                'must be strictly before end'
            ],
            'Hour out of range'     => [
                TimeOfDay::class,
                ['hour' => 99, 'minute' => 0],
                InvalidTimeOfDay::class,
                'Hour must be between 0 and 23, got <99>.'
            ],
            'Negative duration'     => [
                Duration::class,
                [-5],
                InvalidSeconds::class,
                'Seconds must be non-negative, got <-5>.'
            ],
            'Unknown timezone'      => [
                Timezone::class,
                ['value' => 'nope'],
                InvalidTimezone::class,
                'nope'
            ],
            'Unknown in timezones'  => [
                Timezones::class,
                ['timezones' => ['UTC', 'nope']],
                InvalidTimezone::class,
                'nope'
            ],
            'Nested timezone value' => [
                Appointment::class,
                ['zone' => 'nope'],
                InvalidTimezone::class,
                'nope'
            ]
        ];
    }

    public static function acceptedSourcesDataProvider(): array
    {
        return [
            'Time in text'           => [['hour' => '08', 'minute' => '30'], TimeOfDay::from(hour: 8, minute: 30)],
            'Duration in text'       => [['5400'], Duration::fromMinutes(minutes: 90)],
            'Duration by its name'   => [['seconds' => 5400], Duration::fromMinutes(minutes: 90)],
            'Timezone by its name'   => [['value' => 'UTC'], Timezone::utc()],
            'Time with unknown keys' => [
                ['hour' => 8, 'minute' => 30, 'second' => 15],
                TimeOfDay::from(hour: 8, minute: 30)
            ]
        ];
    }

    public static function preservedValuesDataProvider(): array
    {
        $end = Instant::fromString(value: '2026-02-17T10:00:00.900000+00:00');
        $start = Instant::fromString(value: '2026-02-17T10:00:00.123456+00:00');
        $period = Period::from(from: $start, to: $end);

        return [
            'Period'      => [
                ['from' => '2026-02-17T10:00:00.123456+00:00', 'to' => '2026-02-17T10:00:00.900000+00:00'],
                $period
            ],
            'Instant'     => [['2026-02-17T10:00:00.123456+00:00'], $start],
            'Appointment' => [
                [
                    'date'          => '2026-02-18',
                    'time'          => ['hour' => 8, 'minute' => 30],
                    'zone'          => 'America/Sao_Paulo',
                    'period'        => [
                        'from' => '2026-02-17T10:00:00.123456+00:00',
                        'to'   => '2026-02-17T10:00:00.900000+00:00'
                    ],
                    'weekday'       => 3,
                    'bookedAt'      => '2026-02-17T10:00:00.123456+00:00',
                    'duration'      => 5400,
                    'searchTime'    => 1500,
                    'acceptedZones' => ['timezones' => ['UTC', 'Asia/Tokyo']]
                ],
                new Appointment(
                    date: LocalDate::of(year: 2026, month: 2, day: 18),
                    time: TimeOfDay::from(hour: 8, minute: 30),
                    zone: Timezone::from(identifier: 'America/Sao_Paulo'),
                    period: $period,
                    weekday: DayOfWeek::Wednesday,
                    bookedAt: $start,
                    duration: Duration::fromMinutes(minutes: 90),
                    searchTime: Elapsed::fromNanoseconds(nanoseconds: 1500),
                    acceptedZones: Timezones::fromStrings('UTC', 'Asia/Tokyo')
                )
            ]
        ];
    }

    public static function incompleteSourcesDataProvider(): array
    {
        return [
            'Period without end'     => [Period::class, ['from' => '2026-02-17T11:00:00+00:00']],
            'Time without minute'    => [TimeOfDay::class, ['hour' => 8]],
            'Empty duration'         => [Duration::class, []],
            'Timezones without list' => [Timezones::class, ['zones' => ['UTC']]]
        ];
    }
}
