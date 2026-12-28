<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Models;

use TinyBlocks\Time\Timezones;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class ServiceArea implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public string $name, public Timezones $zones)
    {
    }
}
