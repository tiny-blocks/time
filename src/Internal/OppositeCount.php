<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

final class OppositeCount
{
    private function __construct()
    {
    }

    public static function of(int $count): int
    {
        return -max($count, -PHP_INT_MAX);
    }
}
