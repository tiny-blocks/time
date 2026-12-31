<?php

declare(strict_types=1);

namespace TinyBlocks\Time\Internal;

use DateInterval;

final class IsoInterval
{
    private const string WEEKDAY = '/(next|last|this|previous)\s+week\b|weekday|sun|mon(?!th)|tue|wed|thu|fri|sat/i';
    private const array SHORTENED = [
        '/\.?0+S\z/'         => 'S',
        '/(?<=[A-Z])0[A-Z]/' => '',
        '/T\z/'              => '',
        '/P\z/'              => 'PT0S'
    ];
    private const string ELAPSED_DAYS = '%rP%aDT%hH%iM';
    private const string CALENDAR_UNITS = '%rP%yY%mM%dDT%hH%iM';

    private function __construct()
    {
    }

    public static function from(DateInterval $interval): string
    {
        $relativeText = (get_object_vars($interval)['date_string'] ?? null);

        if (is_string($relativeText) && preg_match(self::WEEKDAY, $relativeText) === 1) {
            return $relativeText;
        }

        $hasMonths = ($interval->y !== 0 || $interval->m !== 0);
        $isDifference = is_int($interval->days);
        $units = $interval->format(($isDifference && $hasMonths) ? self::ELAPSED_DAYS : self::CALENDAR_UNITS);
        $template = '%s%.6FS';
        $text = sprintf($template, $units, ($interval->s + $interval->f));

        return (preg_replace(array_keys(self::SHORTENED), self::SHORTENED, $text) ?? $text);
    }
}
