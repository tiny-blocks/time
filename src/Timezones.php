<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use Countable;
use DateTimeZone;
use JsonSerializable;
use TinyBlocks\Collection\Collectible;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Mapper\JsonBehavior;
use TinyBlocks\Time\Exceptions\InvalidCountryCode;
use TinyBlocks\Time\Exceptions\InvalidTimezone;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Immutable collection of Timezone objects.
 *
 * <p>Two instances of this type with the same timezones in the same order are always equal by value.</p>
 */
#[Factory(method: 'from')]
final readonly class Timezones implements Countable, ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const string ALPHA2 = '/^[A-Za-z]{2}$/D';

    /** @param Collectible<Timezone> $timezones */
    private function __construct(private Collectible $timezones)
    {
    }

    /**
     * Creates a Timezones from Timezone objects.
     *
     * @param Timezone ...$timezones One or more Timezone instances.
     * @return Timezones The created collection.
     */
    public static function from(Timezone ...$timezones): Timezones
    {
        return new Timezones(timezones: Collection::createFrom(elements: array_values($timezones)));
    }

    /**
     * Creates a Timezones from the timezones that PHP lists for a country.
     *
     * @param string $alpha2 The ISO 3166-1 alpha-2 country code (e.g. BR).
     * @return Timezones The timezones in the alphabetical order of their identifiers, empty for an unknown country.
     * @throws InvalidCountryCode If the code does not have exactly two letters.
     */
    public static function ofCountry(string $alpha2): Timezones
    {
        if (preg_match(self::ALPHA2, $alpha2) !== 1) {
            throw InvalidCountryCode::becauseFormIsInvalid(alpha2: $alpha2);
        }

        return Timezones::fromStrings(...DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $alpha2));
    }

    /**
     * Creates a Timezones from IANA identifier strings.
     *
     * @param string ...$identifiers One or more IANA timezone identifiers (e.g. America/Sao_Paulo).
     * @return Timezones The created collection.
     * @throws InvalidTimezone If any identifier is not a valid IANA timezone.
     */
    public static function fromStrings(string ...$identifiers): Timezones
    {
        return Timezones::from(...array_map(Timezone::from(...), $identifiers));
    }

    /**
     * Returns all Timezone objects in this collection.
     *
     * @return list<Timezone> The list of all Timezone objects.
     */
    public function all(): array
    {
        /** @var list<Timezone> */
        return [...$this->timezones];
    }

    /**
     * Returns the number of timezones in this collection.
     *
     * @return int The total count.
     */
    public function count(): int
    {
        return $this->timezones->count();
    }

    /**
     * Returns the Timezones as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The IANA identifiers under the key <code>timezones</code>.
     */
    public function toJson(): string
    {
        $template = '{"timezones":[%s]}';
        $identifiers = array_map(static fn(Timezone $timezone): string => $timezone->toJson(), $this->all());

        return sprintf($template, implode(',', $identifiers));
    }

    /**
     * Checks whether the given IANA identifier exists in this collection.
     *
     * @param string $iana The IANA timezone identifier to check (e.g. America/New_York).
     * @return bool True if the identifier exists in this collection, false otherwise.
     */
    public function contains(string $iana): bool
    {
        return !is_null($this->findByIdentifier(iana: $iana));
    }

    /**
     * Returns the Timezones as strings.
     *
     * @return list<string> The list of IANA timezone identifier strings.
     */
    public function toStrings(): array
    {
        return array_column($this->all(), 'value');
    }

    /**
     * Finds a Timezone by its IANA identifier.
     *
     * <p>The search compares the text, so an alias does not find its current name.</p>
     *
     * @param string $iana The IANA timezone identifier to search for (e.g. America/Sao_Paulo).
     * @return Timezone|null The matching Timezone, or null if not found.
     */
    public function findByIdentifier(string $iana): ?Timezone
    {
        return $this->timezones->findBy(static fn(Timezone $timezone): bool => $timezone->value === $iana);
    }

    /**
     * Finds a Timezone by its IANA identifier, falling back to UTC if not found.
     *
     * @param string $iana The IANA timezone identifier to search for (e.g. America/Sao_Paulo).
     * @return Timezone The matching Timezone, or UTC if not found in this collection.
     */
    public function findByIdentifierOrUtc(string $iana): Timezone
    {
        return ($this->findByIdentifier(iana: $iana) ?? Timezone::utc());
    }
}
