<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

final class ScriptedReadings
{
    private int $position = 0;

    public function __construct(private readonly array $readings)
    {
    }

    public function next(): int
    {
        return $this->readings[min($this->position++, (count($this->readings) - 1))];
    }
}
