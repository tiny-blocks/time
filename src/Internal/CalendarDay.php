<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

final class CalendarDay
{
    private function __construct()
    {
    }

    public static function clamp(int $year, int $month, int $day): string
    {
        $isLeapYear = ($year % 4 === 0 && $year % 100 !== 0) || ($year % 400) === 0;

        $existingDay = match ($month) {
            2           => min($day, $isLeapYear ? 29 : 28),
            4, 6, 9, 11 => min($day, 30),
            default     => $day
        };
        $template = '%04d-%02d-%02d';

        return sprintf($template, $year, $month, $existingDay);
    }
}
