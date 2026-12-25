# Time

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/time/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Instant](#instant)
        - [Creating from the current moment](#creating-from-the-current-moment)
        - [Creating from a string](#creating-from-a-string)
        - [Creating from a database timestamp](#creating-from-a-database-timestamp)
        - [Creating from Unix seconds](#creating-from-unix-seconds)
        - [Adding and subtracting time](#adding-and-subtracting-time)
        - [Adding and subtracting months and years](#adding-and-subtracting-months-and-years)
        - [Supported range](#supported-range)
        - [Measuring distance between instants](#measuring-distance-between-instants)
        - [Comparing instants](#comparing-instants)
        - [Emitting with sub-second precision](#emitting-with-sub-second-precision)
        - [Serializing with the mapper](#serializing-with-the-mapper)
        - [Keeping microseconds in the mapper](#keeping-microseconds-in-the-mapper)
    + [Duration](#duration)
        - [Creating durations](#creating-durations)
        - [Arithmetic](#arithmetic)
        - [Division](#division)
        - [Comparing durations](#comparing-durations)
        - [Converting to other units](#converting-to-other-units)
    + [WallClock](#wallclock)
        - [Reading the current moment](#reading-the-current-moment)
        - [Fixing the current moment](#fixing-the-current-moment)
        - [Adapting a PSR-20 clock](#adapting-a-psr-20-clock)
    + [MonotonicClock](#monotonicclock)
        - [Reading the current nanoseconds](#reading-the-current-nanoseconds)
        - [Measuring an elapsed window](#measuring-an-elapsed-window)
    + [Stopwatch](#stopwatch)
        - [Starting a stopwatch](#starting-a-stopwatch)
        - [Reading the elapsed interval](#reading-the-elapsed-interval)
        - [Reading the elapsed interval more than once](#reading-the-elapsed-interval-more-than-once)
    + [Period](#period)
        - [Creating from two instants](#creating-from-two-instants)
        - [Creating from a start and duration](#creating-from-a-start-and-duration)
        - [Getting the duration](#getting-the-duration)
        - [Checking if an instant is contained](#checking-if-an-instant-is-contained)
        - [Detecting overlap](#detecting-overlap)
    + [DayOfWeek](#dayofweek)
        - [Deriving from an Instant](#deriving-from-an-instant)
        - [Checking weekday or weekend](#checking-weekday-or-weekend)
        - [Calculating forward distance](#calculating-forward-distance)
    + [TimeOfDay](#timeofday)
        - [Creating from components](#creating-from-components)
        - [Creating from a string](#creating-from-a-string-1)
        - [Deriving from an Instant](#deriving-from-an-instant-1)
        - [Reading the wall clock of a timezone](#reading-the-wall-clock-of-a-timezone)
        - [Named constructors](#named-constructors)
        - [Comparing times](#comparing-times)
        - [Measuring distance between times](#measuring-distance-between-times)
        - [Converting to other representations](#converting-to-other-representations)
    + [LocalDate](#localdate)
        - [Creating from components](#creating-from-components-1)
        - [Creating from a string](#creating-from-a-string-2)
        - [Today in a timezone](#today-in-a-timezone)
        - [Projecting an Instant](#projecting-an-instant)
        - [Anchoring a date to the timeline](#anchoring-a-date-to-the-timeline)
        - [Comparing dates](#comparing-dates)
        - [Day arithmetic](#day-arithmetic)
        - [Month and year arithmetic](#month-and-year-arithmetic)
        - [Serializing with the mapper](#serializing-with-the-mapper-1)
    + [Timezone](#timezone)
        - [Creating from an identifier](#creating-from-an-identifier)
        - [Creating a UTC timezone](#creating-a-utc-timezone)
        - [Using an alias](#using-an-alias)
        - [Converting to DateTimeZone](#converting-to-datetimezone)
    + [Timezones](#timezones)
        - [Creating from objects](#creating-from-objects)
        - [Creating from strings](#creating-from-strings)
        - [Getting all timezones](#getting-all-timezones)
        - [Finding a timezone by identifier](#finding-a-timezone-by-identifier)
        - [Finding a timezone by identifier with UTC fallback](#finding-a-timezone-by-identifier-with-utc-fallback)
        - [Checking if a timezone exists in the collection](#checking-if-a-timezone-exists-in-the-collection)
        - [Getting all identifiers as strings](#getting-all-identifiers-as-strings)
    + [Value equality](#value-equality)
        - [Checking equality](#checking-equality)
        - [Checking equality across factories](#checking-equality-across-factories)
        - [Checking equality of a nested value object](#checking-equality-of-a-nested-value-object)
    + [JSON](#json)
* [License](#license)
* [Contributing](#contributing)

## Overview

Models time as immutable value objects for PHP, including instants, durations, periods, timezones, time-of-day, local
dates, and day-of-week. All instants are normalized to UTC with microsecond precision, with strict parsing, formatting,
and arithmetic operations. Declared as `final readonly class` for language-level immutability, with structural equality
provided by the tiny-blocks value-object contract.

## Installation

```bash
composer require tiny-blocks/time
```

## How to use

The library provides immutable value objects for representing points in time, quantities of time, and time intervals.
All instants are normalized to UTC internally.

### Instant

An `Instant` represents a single point on the timeline, always stored in UTC with microsecond precision.

#### Creating from the current moment

Captures the current moment with microsecond precision, normalized to UTC.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::now();

$instant->toIso8601();            # 2026-02-17T10:30:00+00:00
$instant->toUnixSeconds();        # 1771324200
$instant->toDateTimeImmutable();  # DateTimeImmutable (UTC, with microseconds)
```

#### Creating from a string

Parses a date-time string with an explicit UTC offset. The value is normalized to UTC regardless of the original offset.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17T13:30:00-03:00');

$instant->toIso8601();     # 2026-02-17T16:30:00+00:00
$instant->toUnixSeconds(); # 1771345800
```

The offset accepts the ISO 8601 zulu designator (`Z`) as an alias for `+00:00`, with or without fractional seconds.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17T10:30:00Z');

$instant->toIso8601();     # 2026-02-17T10:30:00+00:00
$instant->toUnixSeconds(); # 1771324200
```

The hours of the offset go up to 23 and the minutes up to 59, as in RFC 3339. Any other offset raises `InvalidInstant`.
A fraction may have more than six digits. The digits after the microsecond are dropped, never rounded.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

$instant = Instant::fromString(value: '2026-02-17T10:30:00.123456789Z');

$instant->toIso8601(precision: Precision::Microseconds); # 2026-02-17T10:30:00.123456+00:00
```

#### Creating from a database timestamp

Parses a database date-time string as UTC, with or without microsecond precision (e.g. MySQL `DATETIME`
or `DATETIME(6)`).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17 08:27:21.106011');

$instant->toIso8601();                                    # 2026-02-17T08:27:21+00:00
$instant->toDateTimeImmutable()->format('Y-m-d H:i:s.u'); # 2026-02-17 08:27:21.106011
```

Also supports timestamps without fractional seconds:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17 08:27:21');

$instant->toIso8601(); # 2026-02-17T08:27:21+00:00
```

#### Creating from Unix seconds

Creates an `Instant` from a Unix timestamp in seconds.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromUnixSeconds(seconds: 0);

$instant->toIso8601();     # 1970-01-01T00:00:00+00:00
$instant->toUnixSeconds(); # 0
```

#### Adding and subtracting time

Returns a new `Instant` shifted forward or backward by a `Duration`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17T10:00:00+00:00');

$instant->plus(duration: Duration::fromMinutes(minutes: 30))->toIso8601();  # 2026-02-17T10:30:00+00:00
$instant->plus(duration: Duration::fromHours(hours: 2))->toIso8601();       # 2026-02-17T12:00:00+00:00
$instant->minus(duration: Duration::fromSeconds(seconds: 60))->toIso8601(); # 2026-02-17T09:59:00+00:00
```

#### Adding and subtracting months and years

Re-anchors the instant in a timezone (UTC when omitted), shifts the local calendar date by whole months or years with
the same day clamping as `LocalDate`, and normalizes the result back to UTC. The local time of day, including
microseconds, is preserved.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-01-31T10:00:00+00:00');

$instant->plusMonths(months: 1)->toIso8601();   # 2026-02-28T10:00:00+00:00 (clamped)
$instant->plusYears(years: 1)->toIso8601();     # 2027-01-31T10:00:00+00:00
$instant->minusMonths(months: 1)->toIso8601();  # 2025-12-31T10:00:00+00:00
$instant->minusYears(years: 1)->toIso8601();    # 2025-01-31T10:00:00+00:00
```

Passing a timezone re-anchors the shift in that zone. When the resulting local wall time does not exist because of a
spring-forward gap, PHP shifts it forward by the gap.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

$newYork = Timezone::from(identifier: 'America/New_York');
$instant = Instant::fromString(value: '2026-02-08T07:30:00+00:00');

# The local time 2026-02-08 02:30 plus one month targets the non-existent local 2026-03-08 02:30,
# so PHP resolves it forward to 03:30 -04:00.
$instant->plusMonths(months: 1, zone: $newYork)->toIso8601(); # 2026-03-08T07:30:00+00:00
```

When the resulting local wall time happens twice because of a fall-back overlap, the shift keeps the offset the original
instant has in that zone. When neither occurrence has that offset, the earlier of the two is returned, as in
`LocalDate::atTime`. A shift of zero therefore never moves an instant.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

$newYork = Timezone::from(identifier: 'America/New_York');

# The local time 01:33 happens twice on 2027-11-07, first on -04:00 and then on -05:00.
$october = Instant::fromString(value: '2027-10-07T05:33:00+00:00');
$december = Instant::fromString(value: '2027-12-07T06:33:00+00:00');

$october->plusMonths(months: 1, zone: $newYork)->toIso8601();   # 2027-11-07T05:33:00+00:00 (earlier, on -04:00)
$december->minusMonths(months: 1, zone: $newYork)->toIso8601(); # 2027-11-07T06:33:00+00:00 (later, on -05:00)
```

#### Supported range

The latest supported moment is `9999-12-31T23:59:59.999999+00:00`. Every operation that would go past it throws
`InvalidInstant`, a string whose offset moves it into the year 10000 included. The earliest supported moment is the
lowest Unix timestamp an integer holds. Moments before the year 0001 are supported, but `toLocalDate` cannot project
them, since a `LocalDate` goes from 0001 to 9999.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;

$latest = Instant::fromString(value: '9999-12-31T23:59:59+00:00');

$latest->plus(duration: Duration::fromSeconds(seconds: 1)); # throws InvalidInstant
Instant::fromString(value: '9999-12-31T23:59:59-01:00');    # throws InvalidInstant
```

#### Measuring distance between instants

Returns the absolute `Duration` between two `Instant` objects.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$start = Instant::fromString(value: '2026-02-17T10:00:00+00:00');
$end = Instant::fromString(value: '2026-02-17T11:30:00+00:00');

$duration = $start->durationUntil(other: $end);

$duration->toSeconds(); # 5400
$duration->toMinutes(); # 90
$duration->toHours();   # 1
```

The result is always non-negative regardless of direction:

```php
$end->durationUntil(other: $start)->toSeconds(); # 5400
```

A `Duration` counts whole seconds, so an unfinished second is not counted. From `10:00:00.900000` to `10:00:01.100000`
the result is zero seconds.

#### Comparing instants

Provides strict temporal ordering between two `Instant` instances.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$earlier = Instant::fromString(value: '2026-02-17T10:00:00+00:00');
$later = Instant::fromString(value: '2026-02-17T10:30:00+00:00');

$earlier->isBefore(other: $later);         # true
$earlier->isAfter(other: $later);          # false
$earlier->isBeforeOrEqual(other: $later);  # true
$earlier->isAfterOrEqual(other: $later);   # false
$later->isAfter(other: $earlier);          # true
$later->isAfterOrEqual(other: $earlier);   # true
```

#### Emitting with sub-second precision

By default `toIso8601()` emits seconds only. Pass a `Precision` value to include fractional seconds in the output.
Existing callers that omit the argument are unaffected.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

$instant = Instant::fromString(value: '2026-05-23T12:55:10.272097+00:00');

$instant->toIso8601();                                   # 2026-05-23T12:55:10+00:00
$instant->toIso8601(precision: Precision::Seconds);      # 2026-05-23T12:55:10+00:00
$instant->toIso8601(precision: Precision::Microseconds); # 2026-05-23T12:55:10.272097+00:00
$instant->toIso8601(precision: Precision::Milliseconds); # 2026-05-23T12:55:10.272+00:00
```

#### Serializing with the mapper

`Instant` carries a `#[ScalarCodec]`, so `tiny-blocks/mapper` rebuilds it from an ISO 8601 string and writes it back to
the same form, with no mapping to register. As a field on a larger object the value stays a scalar at second precision,
matching the default of `toIso8601()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;

final readonly class Event
{
    public function __construct(public Instant $occurredAt, public string $name)
    {
    }
}

$mapper = Mapper::create();

$event = $mapper->toObject(type: Event::class, source: ['occurredAt' => '2026-02-17T10:30:00+00:00', 'name' => 'launch']);

$mapper->toArray(source: $event); # ['occurredAt' => '2026-02-17T10:30:00+00:00', 'name' => 'launch']
```

#### Keeping microseconds in the mapper

The written form drops the fraction of a second. When the fraction matters, register a codec for `Instant` on the
mapper. It takes the place of the default form for that mapper only.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

final readonly class Measurement
{
    public function __construct(public Instant $takenAt, public string $sensor)
    {
    }
}

$mapper = Mapper::create()->withMapping(
    type: Instant::class,
    mapping: Codec::from(
        decode: static fn(string $value): Instant => Instant::fromString(value: $value),
        encode: static fn(Instant $instant): string => $instant->toIso8601(precision: Precision::Microseconds)
    )
);

$measurement = $mapper->toObject(
    type: Measurement::class,
    source: ['takenAt' => '2026-02-17T10:30:00.123456+00:00', 'sensor' => 'north']
);

$mapper->toArray(source: $measurement); # ['takenAt' => '2026-02-17T10:30:00.123456+00:00', 'sensor' => 'north']
```

### Duration

A `Duration` represents an immutable, unsigned quantity of time measured in seconds. It has no reference point on the
timeline. It expresses only "how much" time.

#### Creating durations

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$zero    = Duration::zero();
$seconds = Duration::fromSeconds(seconds: 90);
$minutes = Duration::fromMinutes(minutes: 30);
$hours   = Duration::fromHours(hours: 2);
$days    = Duration::fromDays(days: 7);
```

All factories reject negative values:

```php
Duration::fromMinutes(minutes: -5); # throws InvalidSeconds
```

#### Arithmetic

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$thirtyMinutes = Duration::fromMinutes(minutes: 30);
$fifteenMinutes = Duration::fromMinutes(minutes: 15);

$thirtyMinutes->plus(other: $fifteenMinutes)->toSeconds();  # 2700 (45 minutes)
$thirtyMinutes->minus(other: $fifteenMinutes)->toSeconds(); # 900 (15 minutes)
```

Subtraction that would produce a negative result throws an exception:

```php
$fifteenMinutes->minus(other: $thirtyMinutes); # throws InvalidSeconds
```

A total above the highest integer throws `InvalidSeconds` as well, from the factories and from `plus`.

#### Division

Returns the number of times one `Duration` fits wholly into another. The result is truncated toward zero:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$total = Duration::fromMinutes(minutes: 90);
$slot = Duration::fromMinutes(minutes: 30);

$total->divide(other: $slot); # 3
```

Division by a zero `Duration` throws an exception:

```php
$total->divide(other: Duration::zero()); # throws InvalidSeconds
```

#### Comparing durations

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$short = Duration::fromMinutes(minutes: 15);
$long = Duration::fromHours(hours: 2);

$short->isLessThan(other: $long);    # true
$long->isGreaterThan(other: $short); # true
$short->isZero();                    # false
Duration::zero()->isZero();          # true
```

#### Converting to other units

Conversions truncate toward zero when the duration is not an exact multiple:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$duration = Duration::fromSeconds(seconds: 5400);

$duration->toSeconds(); # 5400
$duration->toMinutes(); # 90
$duration->toHours();   # 1
$duration->toDays();    # 0
```

### WallClock

A `WallClock` is a source of the current moment. Code that receives one, instead of calling `Instant::now()`, can run at
any chosen moment, in a test for example.

#### Reading the current moment

`SystemWallClock` reads the clock of the operating system.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\SystemWallClock;

$clock = new SystemWallClock();

$clock->now()->toIso8601(); # 2026-02-17T10:30:00+00:00
```

#### Fixing the current moment

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\WallClock;

final readonly class FixedWallClock implements WallClock
{
    public function __construct(private Instant $moment)
    {
    }

    public function now(): Instant
    {
        return $this->moment;
    }
}

$clock = new FixedWallClock(moment: Instant::fromString(value: '2026-02-17T10:30:00+00:00'));

$clock->now()->toIso8601(); # 2026-02-17T10:30:00+00:00
```

#### Adapting a PSR-20 clock

The `now()` of PSR-20 returns a `DateTimeImmutable`, so one class cannot implement both contracts. A small adapter turns
any PSR-20 clock into a `WallClock`. It needs the `psr/clock` package, which this library does not require.

```php
<?php

declare(strict_types=1);

use Psr\Clock\ClockInterface;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\WallClock;

final readonly class PsrWallClock implements WallClock
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function now(): Instant
    {
        return Instant::fromString(value: $this->clock->now()->format('Y-m-d\TH:i:s.uP'));
    }
}
```

### MonotonicClock

A `MonotonicClock` exposes a high-resolution counter for measuring elapsed time, conceptually distinct from `Duration`:
`Duration` is a wall-clock quantity measured in whole seconds, while a monotonic reading is an opaque nanosecond counter
whose absolute value carries no calendar meaning and is only useful as the delta between two readings on the same clock.
The default `SystemMonotonicClock` implementation is backed by PHP's `hrtime(true)`.

#### Reading the current nanoseconds

Returns the current monotonic reading as an integer nanosecond count. The value has no calendar meaning. Treat it as an
opaque counter and only compare it to another reading from the same clock.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\SystemMonotonicClock;

$clock = new SystemMonotonicClock();

$clock->nanoseconds(); # 12345678901234 (an opaque counter, not a calendar value)
```

#### Measuring an elapsed window

Subtract two successive readings on the same clock to obtain the elapsed interval in nanoseconds. Readings are
guaranteed to be non-decreasing.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\SystemMonotonicClock;

$clock = new SystemMonotonicClock();

$start = $clock->nanoseconds();

# Perform the operation whose latency is being measured.
usleep(1000);

$elapsedNanos = $clock->nanoseconds() - $start;
```

### Stopwatch

A `Stopwatch` separates the act of measuring from the value being measured. It captures a starting reading from a
`MonotonicClock` and exposes the accumulated interval as an `Elapsed` value object. The clock is injected explicitly so
the time source stays under the caller's control, and reading the interval is idempotent: invoking `elapsed()` more than
once returns successive measurements from the same starting reading.

`Elapsed` is a pure value object expressed in nanoseconds. It is distinct from `Duration`, which models wall-clock
seconds, and nanosecond and second granularities are kept in separate types so the intent of each measurement stays
explicit at the call site.

#### Starting a stopwatch

Captures the current reading of the provided monotonic clock and returns a stopwatch anchored to that moment.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Stopwatch;
use TinyBlocks\Time\SystemMonotonicClock;

$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());
```

#### Reading the elapsed interval

Returns an `Elapsed` measuring the interval between the starting reading and the current reading of the same clock.
`toMilliseconds()` converts the nanosecond count to milliseconds rounded to two decimal places.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Stopwatch;
use TinyBlocks\Time\SystemMonotonicClock;

$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());

# Perform the operation whose latency is being measured.
usleep(1500);

$stopwatch->elapsed()->toMilliseconds(); # 1.5
```

#### Reading the elapsed interval more than once

The starting reading is captured once and never changes. Each call to `elapsed()` returns a new `Elapsed` measured from
that same anchor, so successive calls report a non-decreasing series of intervals.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Stopwatch;
use TinyBlocks\Time\SystemMonotonicClock;

$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());

usleep(1000);
$firstReading = $stopwatch->elapsed();

usleep(1000);
$secondReading = $stopwatch->elapsed();

$firstReading->toMilliseconds();  # approximately 1.0
$secondReading->toMilliseconds(); # approximately 2.0
```

### Period

A `Period` represents a half-open time interval `[from, to)` between two UTC instants. The start is inclusive and the
end is exclusive.

#### Creating from two instants

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$period = Period::from(
    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
    to: Instant::fromString(value: '2026-02-17T11:00:00+00:00')
);

$period->from->toIso8601(); # 2026-02-17T10:00:00+00:00
$period->to->toIso8601();   # 2026-02-17T11:00:00+00:00
```

The start must be strictly before the end:

```php
Period::from(from: $period->to, to: $period->from); # throws InvalidPeriod
```

#### Creating from a start and duration

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$period = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
    duration: Duration::fromMinutes(minutes: 90)
);

$period->from->toIso8601(); # 2026-02-17T10:00:00+00:00
$period->to->toIso8601();   # 2026-02-17T11:30:00+00:00
```

#### Getting the duration

```php
$period->duration()->toSeconds(); # 5400
$period->duration()->toMinutes(); # 90
```

#### Checking if an instant is contained

The check is inclusive at the start and exclusive at the end:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$period = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
    duration: Duration::fromMinutes(minutes: 90)
);

$period->contains(instant: Instant::fromString(value: '2026-02-17T10:00:00+00:00')); # true (start, inclusive)
$period->contains(instant: Instant::fromString(value: '2026-02-17T10:30:00+00:00')); # true (middle)
$period->contains(instant: Instant::fromString(value: '2026-02-17T11:30:00+00:00')); # false (end, exclusive)
```

#### Detecting overlap

Two half-open intervals `[A, B)` and `[C, D)` overlap when `A < D` and `C < B`:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$periodA = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
    duration: Duration::fromHours(hours: 1)
);
$periodB = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T10:30:00+00:00'),
    duration: Duration::fromHours(hours: 1)
);

$periodA->overlapsWith(other: $periodB); # true
$periodB->overlapsWith(other: $periodA); # true
```

Adjacent periods do not overlap:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$first = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T10:00:00+00:00'),
    duration: Duration::fromHours(hours: 1)
);
$second = Period::startingAt(
    from: Instant::fromString(value: '2026-02-17T11:00:00+00:00'),
    duration: Duration::fromHours(hours: 1)
);

$first->overlapsWith(other: $second); # false
```

### DayOfWeek

A `DayOfWeek` represents a day of the week following ISO 8601, where Monday is 1 and Sunday is 7.

#### Deriving from an Instant

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');
$day = DayOfWeek::fromInstant(instant: $instant);

$day;        # DayOfWeek::Tuesday
$day->value; # 2
```

#### Checking weekday or weekend

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\DayOfWeek;

DayOfWeek::Monday->isWeekday();   # true
DayOfWeek::Monday->isWeekend();   # false
DayOfWeek::Saturday->isWeekday(); # false
DayOfWeek::Saturday->isWeekend(); # true
```

#### Calculating forward distance

Returns the number of days forward from one day to another, always in the range `[0, 6]`. The distance is measured
forward through the week:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\DayOfWeek;

DayOfWeek::Monday->distanceTo(other: DayOfWeek::Wednesday); # 2
DayOfWeek::Friday->distanceTo(other: DayOfWeek::Monday);    # 3 (forward through Sat, Sun, Mon)
DayOfWeek::Monday->distanceTo(other: DayOfWeek::Monday);    # 0
```

### TimeOfDay

A `TimeOfDay` represents a time of day (hour and minute) without date or timezone context. Values range from 00:00 to
23:59.

#### Creating from components

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$time = TimeOfDay::from(hour: 8, minute: 30);

$time->hour;   # 8
$time->minute; # 30
```

#### Creating from a string

Parses a string in `HH:MM` or `HH:MM:SS` format. When seconds are present, they are discarded:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$time = TimeOfDay::fromString(value: '14:30');

$time->hour;   # 14
$time->minute; # 30
```

Also accepts the `HH:MM:SS` format commonly returned by databases:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$time = TimeOfDay::fromString(value: '08:30:00');

$time->hour;       # 8
$time->minute;     # 30
$time->toString(); # 08:30
```

#### Deriving from an Instant

Extracts the time of day from an `Instant` in UTC:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\TimeOfDay;

$instant = Instant::fromString(value: '2026-02-17T14:30:00+00:00');
$time = TimeOfDay::fromInstant(instant: $instant);

$time->hour;   # 14
$time->minute; # 30
```

#### Reading the wall clock of a timezone

`Instant::toTimeOfDay` projects an `Instant` into the time of day a clock on the wall shows in the given timezone. It is
the counterpart of `Instant::toLocalDate`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

$newYork = Timezone::from(identifier: 'America/New_York');
$instant = Instant::fromString(value: '2026-02-17T14:30:00+00:00');

$instant->toTimeOfDay(zone: $newYork)->toString();        # 09:30
$instant->toTimeOfDay(zone: Timezone::utc())->toString(); # 14:30
```

The result is not the time elapsed since midnight. On a day with a daylight saving transition the two differ, and both
occurrences of a repeated hour project to the same time of day.

```php
# Both are 01:30 in New York on 2026-11-01, one hour apart on the timeline.
Instant::fromString(value: '2026-11-01T05:30:00+00:00')->toTimeOfDay(zone: $newYork)->toString(); # 01:30
Instant::fromString(value: '2026-11-01T06:30:00+00:00')->toTimeOfDay(zone: $newYork)->toString(); # 01:30
```

#### Named constructors

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$midnight = TimeOfDay::midnight(); # 00:00
$noon = TimeOfDay::noon();         # 12:00
```

#### Comparing times

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$morning = TimeOfDay::from(hour: 8, minute: 0);
$afternoon = TimeOfDay::from(hour: 14, minute: 30);

$morning->isBefore(other: $afternoon);        # true
$morning->isAfter(other: $afternoon);         # false
$morning->isBeforeOrEqual(other: $afternoon); # true
$afternoon->isAfterOrEqual(other: $morning);  # true
```

#### Measuring distance between times

Returns the `Duration` between two times. The second time must be after the first:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$start = TimeOfDay::from(hour: 8, minute: 0);
$end = TimeOfDay::from(hour: 12, minute: 30);

$duration = $start->durationUntil(other: $end);

$duration->toMinutes(); # 270
```

#### Converting to other representations

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$time = TimeOfDay::from(hour: 8, minute: 30);

$time->toMinutesSinceMidnight();  # 510
$time->toDuration()->toSeconds(); # 30600
$time->toString();                # 08:30
```

### LocalDate

A `LocalDate` is a value object representing a calendar date (year, month, day) without time and without timezone. Dates
are always in the proleptic Gregorian calendar and restricted to the range `0001–9999`.

#### Creating from components

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::of(year: 2026, month: 5, day: 23);

$date->year();        # 2026
$date->month();       # 5
$date->dayOfMonth();  # 23
$date->toIso8601();   # 2026-05-23
```

#### Creating from a string

Accepts only the canonical ISO 8601 date format `YYYY-MM-DD`. Any other format raises `InvalidLocalDate`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::fromString(value: '2026-05-23');

$date->toIso8601(); # 2026-05-23
```

#### Today in a timezone

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\Timezone;

$today = LocalDate::today(zone: Timezone::from(identifier: 'America/Sao_Paulo'));

$today->toIso8601(); # 2026-05-23
```

#### Projecting an Instant

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

$instant = Instant::fromString(value: '2026-05-23T12:00:00+00:00');
$date = $instant->toLocalDate(zone: Timezone::utc());

$date->toIso8601(); # 2026-05-23
```

#### Anchoring a date to the timeline

`atTime` is the inverse of `Instant::toLocalDate`. A `LocalDate` and a `TimeOfDay` are both civil values, so the
timezone is what turns them into a point on the timeline.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;

$date = LocalDate::of(year: 2026, month: 6, day: 15);
$instant = $date->atTime(
    time: TimeOfDay::from(hour: 0, minute: 0),
    zone: Timezone::from(identifier: 'America/Sao_Paulo')
);

$instant->toIso8601(); # 2026-06-15T03:00:00+00:00
```

Daylight saving leaves two civil times that are not one-to-one with the timeline, and both resolve deterministically. A
time inside the spring-forward gap does not exist, and it moves forward by the length of the gap. A time inside the
fall-back overlap happens twice, and it maps to the earlier of the two, the one still on the pre-transition offset.

```php
$springForward = LocalDate::of(year: 2026, month: 3, day: 8);
$newYork = Timezone::from(identifier: 'America/New_York');

# 02:30 does not exist on this day, so it lands where 03:30 lands.
$springForward->atTime(time: TimeOfDay::from(hour: 2, minute: 30), zone: $newYork)->toIso8601();
# 2026-03-08T07:30:00+00:00
```

#### Comparing dates

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$earlier = LocalDate::of(year: 2026, month: 1, day: 1);
$later = LocalDate::of(year: 2026, month: 12, day: 31);

$earlier->isBefore(other: $later);        # true
$earlier->isBeforeOrEqual(other: $later); # true
$later->isAfter(other: $earlier);         # true
$later->isAfterOrEqual(other: $earlier);  # true
```

#### Day arithmetic

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::of(year: 2026, month: 5, day: 23);

$date->plusDays(days: 10)->toIso8601();  # 2026-06-02
$date->minusDays(days: 30)->toIso8601(); # 2026-04-23
```

A shift by days, months, or years that would leave the range `0001–9999` raises `InvalidLocalDate`.

#### Month and year arithmetic

Shifts the year and month, then clamps the day to the last valid day of the target month. A negative count shifts in the
opposite direction.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::of(year: 2026, month: 1, day: 31);

$date->plusMonths(months: 1)->toIso8601();  # 2026-02-28 (clamped, February has 28 days)
$date->plusYears(years: 2)->toIso8601();    # 2028-01-31
$date->minusMonths(months: 2)->toIso8601(); # 2025-11-30 (clamped, November has 30 days)
$date->minusYears(years: 1)->toIso8601();   # 2025-01-31
```

Because the day is clamped, the shift is not associative. Adding a month and then subtracting it does not always restore
the original day.

```php
$date->plusMonths(months: 1)->minusMonths(months: 1)->toIso8601(); # 2026-01-28
```

#### Serializing with the mapper

`LocalDate` carries a `#[ScalarCodec]`, so `tiny-blocks/mapper` rebuilds it from a `YYYY-MM-DD` string and writes it
back to the same date-only form, instead of widening to a full datetime.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\LocalDate;

final readonly class Holiday
{
    public function __construct(public LocalDate $date, public string $name)
    {
    }
}

$mapper = Mapper::create();

$holiday = $mapper->toObject(type: Holiday::class, source: ['date' => '2026-05-23', 'name' => 'Labor Day']);

$mapper->toArray(source: $holiday); # ['date' => '2026-05-23', 'name' => 'Labor Day']
```

### Timezone

A `Timezone` is a value object representing a single valid [IANA timezone](https://www.iana.org) identifier.

#### Creating from an identifier

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;

$timezone = Timezone::from(identifier: 'America/Sao_Paulo');

$timezone->value;      # America/Sao_Paulo
$timezone->toString(); # America/Sao_Paulo
```

#### Creating a UTC timezone

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;

$timezone = Timezone::utc();

$timezone->value; # UTC
```

#### Using an alias

The IANA database keeps the former names of a timezone, such as `Asia/Calcutta`, for backward compatibility. They are
accepted and kept as given. An alias has the offsets of its current name, but it is a different identifier, so the two
are not equal, and the lookups of `Timezones` do not find one by the other.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;

$alias = Timezone::from(identifier: 'Asia/Calcutta');
$current = Timezone::from(identifier: 'Asia/Kolkata');

$alias->value;                   # Asia/Calcutta
$alias->equals(other: $current); # false
```

An offset such as `+03:00`, an abbreviation such as `PDT`, and an identifier in another case raise `InvalidTimezone`.

#### Converting to DateTimeZone

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;

$timezone = Timezone::from(identifier: 'Asia/Tokyo');
$dateTimeZone = $timezone->toDateTimeZone();

$dateTimeZone->getName(); # Asia/Tokyo
```

PHP reads `CET`, `EET`, `MET`, and `WET` as abbreviations without daylight saving time. For these four, the
`DateTimeZone` carries the name the IANA database links them to, such as `Europe/Brussels` for `CET`, which has the
right offset all year.

### Timezones

An immutable collection of `Timezone` objects.

#### Creating from objects

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

$timezones = Timezones::from(
    Timezone::from(identifier: 'America/Sao_Paulo'),
    Timezone::from(identifier: 'America/New_York'),
    Timezone::from(identifier: 'Asia/Tokyo')
);

$timezones->count(); # 3
```

#### Creating from strings

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Europe/London');

$timezones->count();     # 3
$timezones->toStrings(); # ["UTC", "America/Sao_Paulo", "Europe/London"]
```

#### Getting all timezones

Returns all `Timezone` objects in the collection:

```php
$timezones->all(); # [Timezone("UTC"), Timezone("America/Sao_Paulo"), Timezone("Europe/London")]
```

#### Finding a timezone by identifier

Searches for a specific IANA identifier within the collection. Returns `null` if not found.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Asia/Tokyo');

$timezones->findByIdentifier(iana: 'Asia/Tokyo');    # Timezone("Asia/Tokyo")
$timezones->findByIdentifier(iana: 'Europe/London'); # null
```

#### Finding a timezone by identifier with UTC fallback

Searches for a specific IANA identifier within the collection. Returns UTC if not found.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Asia/Tokyo');

$timezones->findByIdentifierOrUtc(iana: 'Asia/Tokyo');    # Timezone("Asia/Tokyo")
$timezones->findByIdentifierOrUtc(iana: 'Europe/London'); # Timezone("UTC")
```

#### Checking if a timezone exists in the collection

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');

$timezones->contains(iana: 'Asia/Tokyo');       # true
$timezones->contains(iana: 'America/New_York'); # false
```

#### Getting all identifiers as strings

Returns all timezone identifiers as plain strings:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('UTC', 'America/Sao_Paulo', 'Europe/London');

$timezones->toStrings(); # ["UTC", "America/Sao_Paulo", "Europe/London"]
```

### Value equality

Every type of this library that implements the value-object contract compares by value, never by instance. A value
object that carries another as a property inherits that, because the comparison walks the properties structurally.

#### Checking equality

Two instances of the same value are equal and share the same hash code, however each one was written.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$morning = Instant::fromString(value: '2026-02-17T08:27:21+00:00');
$sameMoment = Instant::fromString(value: '2026-02-17T05:27:21-03:00');

$morning->equals(other: $sameMoment);             # true, both normalize to the same UTC moment
$morning->hashCode() === $sameMoment->hashCode(); # true
```

#### Checking equality across factories

The factory that built the instance is not part of the value, so instances from different factories are equal.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$parsed = LocalDate::fromString(value: '2026-02-17');
$composed = LocalDate::of(year: 2026, month: 2, day: 17);

$parsed->equals(other: $composed);             # true
$parsed->hashCode() === $composed->hashCode(); # true
```

#### Checking equality of a nested value object

A value object holding another compares by value, because the comparison recurses into each property.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$to = Instant::fromString(value: '2026-02-17T09:00:00+00:00');
$from = Instant::fromString(value: '2026-02-17T08:00:00+00:00');
$sameFrom = Instant::fromString(value: '2026-02-17T05:00:00-03:00');

$period = Period::from(from: $from, to: $to);
$samePeriod = Period::from(from: $sameFrom, to: $to);

$period->equals(other: $samePeriod); # true, the comparison walks into each Instant
```

### JSON

Every value of this library works with `json_encode`, in the same form `tiny-blocks/mapper` writes.

| Type        | JSON                                  | Example                                           |
|-------------|---------------------------------------|---------------------------------------------------|
| `Instant`   | ISO 8601 string in UTC, in seconds    | `"2026-02-17T10:30:00+00:00"`                     |
| `LocalDate` | `YYYY-MM-DD` string                   | `"2026-02-17"`                                    |
| `TimeOfDay` | Object with the hour and the minute   | `{"hour":10,"minute":30}`                         |
| `Timezone`  | IANA identifier                       | `"America/Sao_Paulo"`                             |
| `Timezones` | Object with the list of identifiers   | `{"timezones":["UTC","Asia/Tokyo"]}`              |
| `Period`    | Object with the two instants          | `{"from":"2026-02-17T10:00:00+00:00","to":"..."}` |
| `Duration`  | Number of seconds                     | `1800`                                            |
| `Elapsed`   | Number of nanoseconds                 | `1500000`                                         |
| `DayOfWeek` | ISO 8601 number, from 1 (Monday) to 7 | `2`                                               |

An `Instant` is written in seconds, as `toIso8601()` does by default. To send the fraction, encode the text of
`toIso8601(precision: Precision::Microseconds)` instead.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

$startsAt = Instant::fromString(value: '2026-02-17T10:30:00.250000+00:00');

json_encode(['startsAt' => $startsAt, 'duration' => Duration::fromMinutes(minutes: 30)]);
# {"startsAt":"2026-02-17T10:30:00+00:00","duration":1800}

json_encode(['startsAt' => $startsAt->toIso8601(precision: Precision::Microseconds)]);
# {"startsAt":"2026-02-17T10:30:00.250000+00:00"}
```

## License

Time is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
