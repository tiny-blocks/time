<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Exceptions\InvalidTimezone;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final class TimezoneTest extends TestCase
{
    public function testUtcThenValueIsUtc(): void
    {
        /** @When creating a UTC Timezone */
        $timezone = Timezone::utc();

        /** @Then the value should be UTC */
        self::assertSame('UTC', $timezone->value);
    }

    public function testEqualsWhenAliasThenIsFalse(): void
    {
        /** @Given an identifier the database keeps for backward compatibility */
        $alias = Timezone::from(identifier: 'Asia/Calcutta');

        /** @And its current name */
        $current = Timezone::from(identifier: 'Asia/Kolkata');

        /** @When comparing the two by value */
        $areEqual = $alias->equals(other: $current);

        /** @Then they are two different identifiers */
        self::assertFalse($areEqual);
        self::assertNotSame($alias->hashCode(), $current->hashCode());

        /** @And both have the same offset */
        $moment = new DateTimeImmutable('2026-07-01T00:00:00+00:00');
        self::assertSame(
            $current->toDateTimeZone()->getOffset($moment),
            $alias->toDateTimeZone()->getOffset($moment)
        );
    }

    public function testUtcWhenToStringThenReturnsUtc(): void
    {
        /** @Given a UTC Timezone */
        $timezone = Timezone::utc();

        /** @When converting to string */
        $result = $timezone->toString();

        /** @Then the result should be UTC */
        self::assertSame('UTC', $result);
    }

    public function testEqualsWhenSameIdentifierThenIsTrue(): void
    {
        /** @Given two Timezones built separately from the same identifier */
        $one = Timezone::from(identifier: 'America/Sao_Paulo');
        $other = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @Then they are equal by value and share the hash code */
        self::assertTrue($one->equals(other: $other));
        self::assertSame($one->hashCode(), $other->hashCode());
    }

    public function testUtcWhenToDateTimeZoneThenNameIsUtc(): void
    {
        /** @Given a UTC Timezone */
        $timezone = Timezone::utc();

        /** @When converting to DateTimeZone */
        $dateTimeZone = $timezone->toDateTimeZone();

        /** @Then the DateTimeZone name should be UTC */
        self::assertSame('UTC', $dateTimeZone->getName());
    }

    #[DataProvider('invalidIdentifiersDataProvider')]
    public function testTryFromWhenInvalidIdentifierThenNull(string $identifier): void
    {
        /** @Given an invalid timezone identifier */
        /** @When trying to create a Timezone from it */
        $timezone = Timezone::tryFrom(identifier: $identifier);

        /** @Then there is no timezone */
        self::assertNull($timezone);
    }

    #[DataProvider('validIdentifiersDataProvider')]
    public function testFromWhenValidIdentifierThenValueMatches(string $identifier): void
    {
        /** @Given a valid IANA timezone identifier */
        /** @When creating a Timezone from the identifier */
        $timezone = Timezone::from(identifier: $identifier);

        /** @Then the value should match the given identifier */
        self::assertSame($identifier, $timezone->value);

        /** @And toString should return the same identifier */
        self::assertSame($identifier, $timezone->toString());
    }

    public function testEqualsWhenDifferentIdentifierThenIsFalse(): void
    {
        /** @Given two Timezones with different identifiers */
        $one = Timezone::utc();
        $other = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @Then they are not equal and the hash codes differ */
        self::assertFalse($one->equals(other: $other));
        self::assertNotSame($one->hashCode(), $other->hashCode());
    }

    #[DataProvider('invalidIdentifiersDataProvider')]
    public function testFromWhenInvalidIdentifierThenInvalidTimezone(string $identifier): void
    {
        /** @Given an invalid timezone identifier */
        /** @Then an InvalidTimezone exception should be thrown */
        $this->expectException(InvalidTimezone::class);
        $template = 'Timezone <%s> is invalid.';
        $this->expectExceptionMessage(sprintf($template, $identifier));

        /** @When trying to create a Timezone from the invalid identifier */
        Timezone::from(identifier: $identifier);
    }

    public function testToDateTimeZoneWhenInvokedTwiceThenSameInstance(): void
    {
        /** @Given a Timezone */
        $timezone = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @And another Timezone of the same identifier */
        $sameTimezone = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @When invoked twice */
        $first = $timezone->toDateTimeZone();
        $second = $sameTimezone->toDateTimeZone();

        /** @Then the zone is built once */
        self::assertSame($first, $second);
    }

    public function testFromWhenIdentifierIsListedByPhpThenItIsAccepted(): void
    {
        /** @Given every identifier PHP lists, current and backward compatible */
        $identifiers = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);

        /** @When creating a Timezone from each */
        $timezones = Timezones::fromStrings(...$identifiers);

        /** @Then all of them are accepted and kept as given */
        self::assertSame($identifiers, $timezones->toStrings());
    }

    public function testTryFromWhenValidIdentifierThenTimezoneIsCreated(): void
    {
        /** @Given a valid timezone identifier */
        $identifier = 'Asia/Tokyo';

        /** @When trying to create a Timezone from it */
        $timezone = Timezone::tryFrom(identifier: $identifier);

        /** @Then the timezone has that identifier */
        self::assertSame($identifier, $timezone?->value);
    }

    public function testEqualsWhenOnlyOneWasConvertedThenStateIsUnchanged(): void
    {
        /** @Given a Timezone that is never converted */
        $untouched = Timezone::from(identifier: 'Europe/Lisbon');

        /** @And another Timezone of the same identifier */
        $timezone = Timezone::from(identifier: 'Europe/Lisbon');

        /** @And the second was converted to a DateTimeZone */
        $timezone->toDateTimeZone();

        /** @When comparing the two by value */
        $areEqual = $timezone->equals(other: $untouched);

        /** @Then both are still equal, with the same hash code and the same serialized form */
        self::assertTrue($areEqual);
        self::assertSame($untouched->hashCode(), $timezone->hashCode());
        self::assertSame(serialize($untouched), serialize($timezone));
    }

    #[DataProvider('validIdentifiersDataProvider')]
    public function testFromWhenValidIdentifierThenDateTimeZoneNameMatches(string $identifier): void
    {
        /** @Given a Timezone created from a valid identifier */
        $timezone = Timezone::from(identifier: $identifier);

        /** @When converting to DateTimeZone */
        $dateTimeZone = $timezone->toDateTimeZone();

        /** @Then the DateTimeZone name should match the original identifier */
        self::assertSame($identifier, $dateTimeZone->getName());
    }

    public function testFromWhenTextHasUnprintableBytesThenMessageEscapesThem(): void
    {
        /** @Given an identifier followed by a forged line of a log */
        $identifier = "UTC\n[error] forged";

        /** @Then the message of the exception should stay in one line */
        $this->expectException(InvalidTimezone::class);
        $this->expectExceptionMessage('Timezone <UTC\n[error] forged> is invalid.');

        /** @When trying to create a Timezone from it */
        Timezone::from(identifier: $identifier);
    }

    #[DataProvider('seasonalIdentifiersDataProvider')]
    public function testToDateTimeZoneWhenIdentifierReadsAsAbbreviationThenSummerTimeIsKept(
        string $identifier,
        string $expectedName,
        int $expectedSummerOffset
    ): void {
        /** @Given an identifier PHP reads as an abbreviation without daylight saving time */
        $timezone = Timezone::from(identifier: $identifier);

        /** @When converting to DateTimeZone */
        $dateTimeZone = $timezone->toDateTimeZone();

        /** @Then the zone is the one the database links the identifier to */
        self::assertSame($expectedName, $dateTimeZone->getName());

        /** @And it has the daylight saving offset in July */
        $july = new DateTimeImmutable('2026-07-01T00:00:00+00:00');
        self::assertSame($expectedSummerOffset, $dateTimeZone->getOffset($july));

        /** @And the identifier is kept as given */
        self::assertSame($identifier, $timezone->value);
    }

    #[DataProvider('defaultTimezonesDataProvider')]
    public function testLocalThenIsTheDefaultTimezoneOfPhp(string $default, string $expected): void
    {
        /** @Given the default timezone before the test */
        $previous = date_default_timezone_get();

        /** @And another default timezone */
        date_default_timezone_set($default);

        /** @When reading the local timezone */
        $timezone = Timezone::local();

        /** @Then it is the default one, in the case of its identifier */
        date_default_timezone_set($previous);
        self::assertSame($expected, $timezone->value);
    }

    public static function validIdentifiersDataProvider(): array
    {
        return [
            'UTC'               => ['identifier' => 'UTC'],
            'GMT'               => ['identifier' => 'GMT'],
            'EST5EDT'           => ['identifier' => 'EST5EDT'],
            'Etc/UTC'           => ['identifier' => 'Etc/UTC'],
            'Asia/Tokyo'        => ['identifier' => 'Asia/Tokyo'],
            'US/Eastern'        => ['identifier' => 'US/Eastern'],
            'Asia/Calcutta'     => ['identifier' => 'Asia/Calcutta'],
            'Asia/Kolkata'      => ['identifier' => 'Asia/Kolkata'],
            'Europe/London'     => ['identifier' => 'Europe/London'],
            'Pacific/Auckland'  => ['identifier' => 'Pacific/Auckland'],
            'Australia/Sydney'  => ['identifier' => 'Australia/Sydney'],
            'America/New_York'  => ['identifier' => 'America/New_York'],
            'America/Sao_Paulo' => ['identifier' => 'America/Sao_Paulo']
        ];
    }

    public static function invalidIdentifiersDataProvider(): array
    {
        return [
            'Spaces'         => ['identifier' => 'America/ New_York'],
            'Partial'        => ['identifier' => 'America/'],
            'Plain text'     => ['identifier' => 'Invalid/Timezone'],
            'Lowercase'      => ['identifier' => 'america/sao_paulo'],
            'Abbreviation'   => ['identifier' => 'PDT'],
            'Empty string'   => ['identifier' => ''],
            'Numeric offset' => ['identifier' => '+00:00']
        ];
    }

    public static function seasonalIdentifiersDataProvider(): array
    {
        return [
            'CET' => ['identifier' => 'CET', 'expectedName' => 'Europe/Brussels', 'expectedSummerOffset' => 7200],
            'EET' => ['identifier' => 'EET', 'expectedName' => 'Europe/Athens', 'expectedSummerOffset' => 10800],
            'MET' => ['identifier' => 'MET', 'expectedName' => 'Europe/Brussels', 'expectedSummerOffset' => 7200],
            'WET' => ['identifier' => 'WET', 'expectedName' => 'Europe/Lisbon', 'expectedSummerOffset' => 3600]
        ];
    }

    public static function defaultTimezonesDataProvider(): array
    {
        return [
            'Identifier'    => ['default' => 'Asia/Tokyo', 'expected' => 'Asia/Tokyo'],
            'In lower case' => ['default' => 'asia/tokyo', 'expected' => 'Asia/Tokyo']
        ];
    }
}
