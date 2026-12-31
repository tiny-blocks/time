<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Time\Models\ServiceArea;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Exceptions\InvalidCountryCode;
use TinyBlocks\Time\Exceptions\InvalidTimezone;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final class TimezonesTest extends TestCase
{
    public function testFromThenEmptyCollection(): void
    {
        /** @When creating an empty Timezones collection */
        $timezones = Timezones::from();

        /** @Then the count should be zero */
        self::assertSame(0, $timezones->count());

        /** @And all() should return an empty array */
        self::assertSame([], $timezones->all());

        /** @And toStrings() should return an empty array */
        self::assertSame([], $timezones->toStrings());
    }

    public function testEqualsWhenOrderDiffersThenIsFalse(): void
    {
        /** @Given a collection of timezones */
        $timezones = Timezones::fromStrings('UTC', 'Asia/Tokyo');

        /** @When comparing it with the same timezones in another order */
        $isEqual = $timezones->equals(other: Timezones::fromStrings('Asia/Tokyo', 'UTC'));

        /** @Then they are not equal */
        self::assertFalse($isEqual);
    }

    public function testEqualsWhenSameTimezonesThenIsTrue(): void
    {
        /** @Given a collection built from identifiers */
        $timezones = Timezones::fromStrings('UTC', 'Asia/Tokyo');

        /** @And a collection of the same timezones built from objects */
        $rebuilt = Timezones::from(Timezone::utc(), Timezone::from(identifier: 'Asia/Tokyo'));

        /** @When comparing them */
        $isEqual = $timezones->equals(other: $rebuilt);

        /** @Then they are equal */
        self::assertTrue($isEqual);

        /** @And they have the same hash */
        self::assertSame($timezones->hashCode(), $rebuilt->hashCode());
    }

    public function testEqualsWhenOtherIsShorterThenIsFalse(): void
    {
        /** @Given a collection of two timezones */
        $timezones = Timezones::fromStrings('UTC', 'Asia/Tokyo');

        /** @When comparing it with a collection of only the first */
        $isEqual = $timezones->equals(other: Timezones::fromStrings('UTC'));

        /** @Then they are not equal */
        self::assertFalse($isEqual);
    }

    public function testCountWhenTwoTimezonesThenIsCountable(): void
    {
        /** @Given a Timezones collection */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo');

        /** @When counting via the native count() function */
        $count = count($timezones);

        /** @Then the count should be 2 */
        self::assertSame(2, $count);
    }

    public function testCountWhenManyTimezonesThenMatchesAllSize(): void
    {
        /** @Given a Timezones collection with four items */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Asia/Tokyo', 'Europe/London');

        /** @When checking the count */
        $count = $timezones->count();

        /** @Then count should match the number of items in all() */
        self::assertCount($count, $timezones->all());
    }

    public function testContainsWhenIdentifierExistsThenReturnsTrue(): void
    {
        /** @Given a Timezones collection with known identifiers */
        $timezones = Timezones::fromStrings('America/Sao_Paulo', 'America/New_York');

        /** @When checking if 'America/Sao_Paulo' is contained */
        $result = $timezones->contains(iana: 'America/Sao_Paulo');

        /** @Then it should return true */
        self::assertTrue($result);
    }

    public function testEqualsWhenOwnersHoldSameTimezonesThenIsTrue(): void
    {
        /** @Given a value object that holds a collection of timezones */
        $area = new ServiceArea(name: 'Pacific', zones: Timezones::fromStrings('Asia/Tokyo', 'Asia/Seoul'));

        /** @And another that holds a rebuilt collection */
        $rebuilt = new ServiceArea(name: 'Pacific', zones: Timezones::fromStrings('Asia/Tokyo', 'Asia/Seoul'));

        /** @When comparing the owners */
        $isEqual = $area->equals(other: $rebuilt);

        /** @Then they are equal */
        self::assertTrue($isEqual);
    }

    public function testFromWhenMultipleTimezonesThenPreservesOrder(): void
    {
        /** @Given a Timezone for São Paulo */
        $first = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @And a Timezone for New York */
        $second = Timezone::from(identifier: 'America/New_York');

        /** @And a Timezone for Tokyo */
        $third = Timezone::from(identifier: 'Asia/Tokyo');

        /** @When creating a Timezones collection */
        $timezones = Timezones::from($first, $second, $third);

        /** @Then the collection should contain three items */
        self::assertSame(3, $timezones->count());

        /** @And the first should be America/Sao_Paulo */
        self::assertSame('America/Sao_Paulo', $timezones->all()[0]->value);

        /** @And the second should be America/New_York */
        self::assertSame('America/New_York', $timezones->all()[1]->value);

        /** @And the third should be Asia/Tokyo */
        self::assertSame('Asia/Tokyo', $timezones->all()[2]->value);
    }

    public function testContainsWhenIdentifierMissingThenReturnsFalse(): void
    {
        /** @Given a Timezones collection with known identifiers */
        $timezones = Timezones::fromStrings('America/Sao_Paulo', 'America/New_York');

        /** @When checking if 'Asia/Tokyo' is contained */
        $result = $timezones->contains(iana: 'Asia/Tokyo');

        /** @Then it should return false */
        self::assertFalse($result);
    }

    public function testFromWhenArgumentsAreNamedThenTimezonesAreAList(): void
    {
        /** @Given timezones under the names of their use */
        $zones = ['home' => Timezone::utc(), 'away' => Timezone::from(identifier: 'Asia/Tokyo')];

        /** @When creating a collection from them */
        $timezones = Timezones::from(...$zones);

        /** @Then the names are not kept */
        self::assertSame([$zones['home'], $zones['away']], $timezones->all());
    }

    public function testFromWhenSingleTimezoneThenCollectionHasOneItem(): void
    {
        /** @Given a single Timezone object */
        $timezone = Timezone::from(identifier: 'America/Sao_Paulo');

        /** @When creating a Timezones collection */
        $timezones = Timezones::from($timezone);

        /** @Then the collection should contain exactly one item */
        self::assertSame(1, $timezones->count());

        /** @And the item should match the original Timezone */
        self::assertSame('America/Sao_Paulo', $timezones->all()[0]->value);
    }

    public function testFindByIdentifierWhenAliasThenCurrentNameIsNotFound(): void
    {
        /** @Given a collection with the current name of a timezone */
        $timezones = Timezones::fromStrings('Asia/Kolkata');

        /** @When searching for its backward compatible alias */
        $timezone = $timezones->findByIdentifier(iana: 'Asia/Calcutta');

        /** @Then nothing is found, because the identifiers are compared as text */
        self::assertNull($timezone);
    }

    public function testFromStringsWhenInvalidIdentifierThenInvalidTimezone(): void
    {
        /** @Then an InvalidTimezone exception should be thrown */
        $this->expectException(InvalidTimezone::class);
        $this->expectExceptionMessage('Timezone <Invalid/Zone> is invalid.');

        /** @When creating a Timezones collection with a mix of valid and invalid identifier strings */
        Timezones::fromStrings('UTC', 'Invalid/Zone');
    }

    public function testContainsWhenIdentifierHasAnotherCaseThenReturnsFalse(): void
    {
        /** @Given a collection with an identifier in its exact case */
        $timezones = Timezones::fromStrings('America/Sao_Paulo');

        /** @When searching for it in lower case */
        $isFound = $timezones->contains(iana: 'america/sao_paulo');

        /** @Then it is not found */
        self::assertFalse($isFound);
    }

    public function testFindByIdentifierWhenIdentifierMissingThenReturnsNull(): void
    {
        /** @Given a Timezones collection without Europe/London */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo');

        /** @When searching for a non-existing identifier */
        $found = $timezones->findByIdentifier(iana: 'Europe/London');

        /** @Then null should be returned */
        self::assertNull($found);
    }

    public function testFromStringsWhenValidIdentifiersThenCollectionIsCreated(): void
    {
        /** @When creating a Timezones collection from IANA identifier strings */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Europe/London');

        /** @Then the collection should contain all three items */
        self::assertSame(3, $timezones->count());

        /** @And the values should match the input order */
        self::assertSame(['UTC', 'America/Sao_Paulo', 'Europe/London'], $timezones->toStrings());
    }

    public function testFindByIdentifierWhenIdentifierExistsThenReturnsTimezone(): void
    {
        /** @Given a Timezones collection with multiple identifiers */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Asia/Tokyo');

        /** @When searching for an existing identifier */
        $found = $timezones->findByIdentifier(iana: 'Asia/Tokyo');

        /** @Then the matching Timezone should be returned */
        self::assertNotNull($found);
        self::assertSame('Asia/Tokyo', $found->value);
    }

    public function testToStringsWhenCollectionGivenThenReturnsPlainIdentifiers(): void
    {
        /** @Given a Timezones collection */
        $timezones = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');

        /** @When converting to strings */
        $strings = $timezones->toStrings();

        /** @Then each identifier should match its corresponding Timezone value */
        self::assertSame(
            array_map(static fn(Timezone $timezone): string => $timezone->value, $timezones->all()),
            $strings
        );
    }

    public function testFindByIdentifierOrUtcWhenIdentifierMissingThenReturnsUtc(): void
    {
        /** @Given a Timezones collection without Europe/London */
        $timezones = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');

        /** @When searching for a non-existing identifier */
        $found = $timezones->findByIdentifierOrUtc(iana: 'Europe/London');

        /** @Then UTC should be returned as fallback */
        self::assertSame('UTC', $found->value);
    }

    public function testFromStringsWhenSameIdentifiersThenInstancesAreConsistent(): void
    {
        /** @Given a first Timezones collection */
        $first = Timezones::fromStrings('UTC', 'America/Sao_Paulo');

        /** @And a second Timezones collection from the same identifiers */
        $second = Timezones::fromStrings('UTC', 'America/Sao_Paulo');

        /** @When converting the first to strings */
        $strings = $first->toStrings();

        /** @Then they should be identical to the second's string representation */
        self::assertSame($strings, $second->toStrings());

        /** @And their counts should match */
        self::assertSame($first->count(), $second->count());
    }

    public function testFromStringsWhenArgumentsAreNamedThenMapperReadsItsOwnText(): void
    {
        /** @Given a mapper */
        $mapper = Mapper::create();

        /** @And a collection created from identifiers under the names of their use */
        $timezones = Timezones::fromStrings(...['home' => 'UTC', 'away' => 'Asia/Tokyo']);

        /** @When writing the collection and reading it back */
        $restored = $mapper->toObject(type: Timezones::class, source: $mapper->toJson(source: $timezones));

        /** @Then the restored collection is equal to the original */
        self::assertTrue($timezones->equals(other: $restored));
    }

    public function testFindByIdentifierOrUtcWhenIdentifierExistsThenReturnsTimezone(): void
    {
        /** @Given a Timezones collection with multiple identifiers */
        $timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Asia/Tokyo');

        /** @When searching for an existing identifier */
        $found = $timezones->findByIdentifierOrUtc(iana: 'Asia/Tokyo');

        /** @Then the matching Timezone should be returned */
        self::assertSame('Asia/Tokyo', $found->value);
    }

    public function testFromStringsWhenIdentifiersGivenThenInsertionOrderIsPreserved(): void
    {
        /** @Given identifiers in a specific order */
        $identifiers = ['Pacific/Auckland', 'Asia/Tokyo', 'UTC', 'America/New_York'];

        /** @When creating a collection from those strings */
        $timezones = Timezones::fromStrings(...$identifiers);

        /** @Then toStrings should preserve the original order */
        self::assertSame($identifiers, $timezones->toStrings());
    }

    #[DataProvider('invalidCountryCodesDataProvider')]
    public function testOfCountryWhenCodeHasNotTwoLettersThenInvalidCountryCode(string $alpha2): void
    {
        /** @Given a value without exactly two letters */

        /** @Then an exception indicating that the code is invalid is thrown */
        $this->expectException(InvalidCountryCode::class);

        /** @When the timezones of the country are listed */
        Timezones::ofCountry(alpha2: $alpha2);
    }

    public function testOfCountryWhenCodeIsOfACountryThenListsItsTimezones(): void
    {
        /** @Given the code of a country with one timezone */
        $alpha2 = 'JP';

        /** @When the timezones of the country are listed */
        $timezones = Timezones::ofCountry(alpha2: $alpha2);

        /** @Then the list has that timezone */
        self::assertSame(['Asia/Tokyo'], $timezones->toStrings());
    }

    public function testOfCountryWhenCodeIsUnknownThenIsEmpty(): void
    {
        /** @Given a code that belongs to no country */
        $alpha2 = 'ZZ';

        /** @When the timezones of the country are listed */
        $timezones = Timezones::ofCountry(alpha2: $alpha2);

        /** @Then there is none */
        self::assertSame(0, $timezones->count());
    }

    public static function invalidCountryCodesDataProvider(): array
    {
        return [
            'Empty'         => ['alpha2' => ''],
            'Digits'        => ['alpha2' => '12'],
            'One letter'    => ['alpha2' => 'B'],
            'Line feed'     => ['alpha2' => "BR\n"],
            'Three letters' => ['alpha2' => 'BRA']
        ];
    }
}
