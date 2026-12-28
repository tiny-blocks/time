<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Models;

use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Time\Instant;

/**
 * @extends Collection<Instant>
 */
#[ElementType(Instant::class)]
final class Milestones extends Collection
{
}
