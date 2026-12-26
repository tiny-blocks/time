<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Models;

use TinyBlocks\Time\Period;

final readonly class Rental
{
    public function __construct(public Period $period)
    {
    }
}
