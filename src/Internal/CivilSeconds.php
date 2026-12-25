<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

final class CivilSeconds
{
    private const int YEARS_PER_CYCLE = 400;
    private const int SECONDS_PER_CYCLE = 12622780800;

    private function __construct()
    {
    }

    public static function of(string $canonical): int
    {
        $equivalentYear = ((int)$canonical + self::YEARS_PER_CYCLE);

        return (gmmktime(
            (int)substr($canonical, 11),
            (int)substr($canonical, 14),
            (int)substr($canonical, 17),
            (int)substr($canonical, 5),
            (int)substr($canonical, 8),
            $equivalentYear
        ) - self::SECONDS_PER_CYCLE);
    }
}
