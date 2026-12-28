<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Time\Models\Event;
use Test\TinyBlocks\Time\Models\Milestones;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

final class InstantSerializationTest extends TestCase
{
    public function testToArrayWhenInstantFieldThenEmitsIso8601Seconds(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an event carrying an instant and a name */
        $event = new Event(name: 'launch', occurredAt: Instant::fromString(value: '2026-02-17T10:30:00+00:00'));

        /** @When the event is serialized to an array */
        $array = $mapper->toArray(source: $event);

        /** @Then the instant is written as a second-precision ISO 8601 string */
        self::assertSame(['name' => 'launch', 'occurredAt' => '2026-02-17T10:30:00+00:00'], $array);
    }

    public function testToObjectWhenInstantFromOffsetStringThenNormalizesToUtc(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an instant is rebuilt from a string carrying a non-UTC offset */
        $instant = $mapper->toObject(type: Instant::class, source: '2026-02-17T13:30:00-03:00');

        /** @Then the instant equals the same moment expressed in UTC */
        self::assertEquals(Instant::fromString(value: '2026-02-17T16:30:00+00:00'), $instant);
    }

    public function testToScalarWhenConfigurationIsTheDefaultThenTextIsInSeconds(): void
    {
        /** @Given an instant with a fraction of a second */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00');

        /** @When its scalar is asked under the default configuration */
        $scalar = $instant->toScalar(configuration: Configuration::default());

        /** @Then the fraction is left out */
        self::assertSame('2026-02-17T10:30:00+00:00', $scalar);
    }

    public function testToObjectWhenInstantFromInvalidStringThenThrowsInvalidInstant(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then the value cannot be decoded into a valid instant */
        $this->expectException(InvalidInstant::class);

        /** @When an instant is rebuilt from a non-date string */
        $mapper->toObject(type: Instant::class, source: 'not-a-date');
    }

    public function testUnserializeWhenWrittenByAnEarlierVersionThenInstantIsRestored(): void
    {
        /** @Given the serialized form version 2.8 of the library gives an Instant */
        $template = "O:23:\"%1\$s\":1:{s:34:\"\0%1\$s\0canonical\";s:32:\"%2\$s\";}";

        /** @And an Instant stored in that form */
        $serialized = sprintf($template, 'TinyBlocks\Time\Instant', '2026-02-17T10:30:00.123456+00:00');

        /** @When it is unserialized */
        $instant = unserialize($serialized);

        /** @Then it equals the same moment and serializes to the same text */
        self::assertEquals(Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00'), $instant);
        self::assertSame($serialized, serialize($instant));
    }

    public function testToArrayWhenMicrosecondCodecIsRegisteredThenRoundTripsTheInstant(): void
    {
        /** @Given a mapper with a codec that writes instants in microseconds */
        $mapper = Mapper::create()->withMapping(type: Instant::class, mapping: Codec::from(
            decode: static fn(string $value): Instant => Instant::fromString(value: $value),
            encode: static fn(Instant $instant): string => $instant->toIso8601(precision: Precision::Microseconds)
        ));

        /** @And an event whose instant has a fraction of a second */
        $event = new Event(name: 'launch', occurredAt: Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00'));

        /** @When the event is serialized to an array */
        $array = $mapper->toArray(source: $event);

        /** @Then the fraction is written */
        self::assertSame(['name' => 'launch', 'occurredAt' => '2026-02-17T10:30:00.123456+00:00'], $array);

        /** @And the event rebuilt from it holds the same instant */
        $rebuilt = $mapper->toObject(type: Event::class, source: $array);
        self::assertTrue($event->occurredAt->equals(other: $rebuilt->occurredAt));
    }

    public function testToArrayWhenMicrosecondsArePreservedThenEveryInstantOfAListIsReadBack(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a list of instants within the same second */
        $milestones = Milestones::createFrom(elements: [
            Instant::fromString(value: '2026-02-17T10:30:00.000001+00:00'),
            Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00')
        ]);

        /** @When the list is written with its microseconds */
        $written = $mapper->toArray(
            source: $milestones,
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then each fraction is written */
        self::assertSame(['2026-02-17T10:30:00.000001+00:00', '2026-02-17T10:30:00.123456+00:00'], $written);

        /** @And the list read from it holds the same instants */
        self::assertTrue($milestones->equals(other: $mapper->toObject(type: Milestones::class, source: $written)));
    }
}
