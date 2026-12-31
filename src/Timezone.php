<?php

declare(strict_types=1);

namespace TinyBlocks\Time;

use DateTimeZone;
use JsonSerializable;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Mapper\JsonBehavior;
use TinyBlocks\Time\Exceptions\InvalidTimezone;
use TinyBlocks\Time\Internal\TimezoneDatabase;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Represents a single IANA timezone identifier (e.g. America/Sao_Paulo).
 *
 * <p>Two instances of this type for the same identifier are always equal by value. The identifiers the IANA
 * database keeps for backward compatibility, such as <code>Asia/Calcutta</code>, are accepted and kept as
 * given. Such an alias has the offsets of its current name, <code>Asia/Kolkata</code>, but the two are different
 * identifiers and therefore are not equal.</p>
 */
#[Factory(method: 'from')]
final readonly class Timezone implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private function __construct(public string $value)
    {
    }

    /**
     * Creates a Timezone representing UTC.
     *
     * @return Timezone The UTC Timezone instance.
     */
    public static function utc(): Timezone
    {
        return new Timezone(value: 'UTC');
    }

    /**
     * Creates a Timezone from a valid IANA identifier.
     *
     * <p>The accepted identifiers are the ones PHP lists, current and backward compatible, in their exact
     * case. An offset such as <code>+03:00</code> or an abbreviation such as <code>PDT</code> is not an
     * identifier.</p>
     *
     * @param string $identifier The IANA timezone identifier (e.g. America/Sao_Paulo).
     * @return Timezone The created Timezone instance.
     * @throws InvalidTimezone If the identifier is not a valid IANA timezone.
     */
    public static function from(string $identifier): Timezone
    {
        return (Timezone::tryFrom(identifier: $identifier)
            ?? throw InvalidTimezone::becauseIdentifierIsInvalid(identifier: $identifier));
    }

    /**
     * Creates a Timezone from the default timezone of PHP.
     *
     * <p>It is the one of <code>date.timezone</code> or <code>date_default_timezone_set()</code>, and UTC when none is
     * set.</p>
     *
     * @return Timezone The created instance.
     */
    public static function local(): Timezone
    {
        return new Timezone(value: TimezoneDatabase::local());
    }

    /**
     * Creates a Timezone from a valid IANA identifier, or returns null when the identifier is not valid.
     *
     * <p>Accepts exactly what {@see Timezone::from()} accepts. Use it when an unknown identifier is an expected
     * answer.</p>
     *
     * @param string $identifier The IANA timezone identifier (e.g. America/Sao_Paulo).
     * @return Timezone|null The created Timezone instance, or null where {@see Timezone::from()} throws.
     */
    public static function tryFrom(string $identifier): ?Timezone
    {
        return TimezoneDatabase::omits(identifier: $identifier) ? null : new Timezone(value: $identifier);
    }

    /**
     * Returns the Timezone as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The IANA timezone identifier, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, str_replace('/', '\/', $this->value));
    }

    /**
     * Returns the Timezone as a string.
     *
     * @return string The IANA timezone identifier.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Returns the Timezone as a DateTimeZone.
     *
     * <p>PHP reads <code>CET</code>, <code>EET</code>, <code>MET</code>, and <code>WET</code> as abbreviations
     * without daylight saving time. For these four the result carries the name the IANA database links them to,
     * such as <code>Europe/Brussels</code> for <code>CET</code>, which has the right offset all year.</p>
     *
     * @return DateTimeZone The corresponding DateTimeZone.
     */
    public function toDateTimeZone(): DateTimeZone
    {
        return TimezoneDatabase::zoneOf(identifier: $this->value);
    }
}
