<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use Closure;

final readonly class Pause
{
    private const int LONGEST_SECONDS = 2147483647;
    private const int MICROSECONDS_PER_SECOND = 1_000_000;

    private function __construct(private int $seconds, private int $microseconds)
    {
    }

    public static function of(int $microseconds): Pause
    {
        return new Pause(
            seconds: intdiv($microseconds, self::MICROSECONDS_PER_SECOND),
            microseconds: ($microseconds % self::MICROSECONDS_PER_SECOND)
        );
    }

    public function through(Closure $pauseSeconds, Closure $pauseMicroseconds): void
    {
        for ($seconds = $this->seconds; $seconds > 0; $seconds -= self::LONGEST_SECONDS) {
            $pauseSeconds(min($seconds, self::LONGEST_SECONDS));
        }

        $pauseMicroseconds($this->microseconds);
    }
}
