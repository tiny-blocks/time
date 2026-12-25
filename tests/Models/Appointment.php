<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Models;

use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Elapsed;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\Period;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final readonly class Appointment
{
    public function __construct(
        public LocalDate $date,
        public TimeOfDay $time,
        public Timezone $zone,
        public Period $period,
        public DayOfWeek $weekday,
        public Instant $bookedAt,
        public Duration $duration,
        public Elapsed $searchTime,
        public Timezones $acceptedZones
    ) {
    }
}
