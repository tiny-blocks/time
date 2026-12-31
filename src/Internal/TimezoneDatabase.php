<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateTimeZone;

final class TimezoneDatabase
{
    private const array SEASONAL_LINKS = [
        'CET' => 'Europe/Brussels',
        'EET' => 'Europe/Athens',
        'MET' => 'Europe/Brussels',
        'WET' => 'Europe/Lisbon'
    ];

    private static array $zones = [];

    private static ?array $identifiers = null;

    private function __construct()
    {
    }

    public static function omits(string $identifier): bool
    {
        TimezoneDatabase::$identifiers ??= array_flip(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC));

        return !isset(TimezoneDatabase::$identifiers[$identifier]);
    }

    public static function local(): string
    {
        $default = date_default_timezone_get();

        return TimezoneDatabase::omits(identifier: $default)
            ? (array_find(
                DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),
                static fn(string $identifier): bool => strcasecmp($identifier, $default) === 0
            ) ?? $default)
            : $default;
    }

    public static function zoneOf(string $identifier): DateTimeZone
    {
        $known = (TimezoneDatabase::$zones[$identifier] ?? null);

        if ($known instanceof DateTimeZone) {
            return $known;
        }

        $zone = new DateTimeZone(timezone: (self::SEASONAL_LINKS[$identifier] ?? $identifier));
        TimezoneDatabase::$zones[$identifier] = $zone;

        return $zone;
    }
}
