# Time

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/time/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Instant](#instant)
        - [Creating](#creating)
        - [Formatting and converting](#formatting-and-converting)
        - [Adding and subtracting](#adding-and-subtracting)
        - [Comparing and measuring](#comparing-and-measuring)
    + [Duration](#duration)
    + [Period](#period)
    + [LocalDate](#localdate)
        - [Shifting a date](#shifting-a-date)
        - [Converting between dates and instants](#converting-between-dates-and-instants)
    + [TimeOfDay](#timeofday)
    + [DayOfWeek](#dayofweek)
    + [Timezone](#timezone)
    + [Timezones](#timezones)
    + [WallClock](#wallclock)
    + [Stopwatch](#stopwatch)
    + [Equality](#equality)
    + [JSON and mapper](#json-and-mapper)
    + [Exceptions](#exceptions)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Models time as immutable value objects for PHP. Each concept has its own type: a moment, a quantity of time, an
interval, a date, a time of day, a day of the week and a timezone. Code states which one it means, and invalid values
are refused when they are created.

Moments are always kept in UTC with microsecond precision. A timezone is used only where a calendar date or a wall clock
is involved, and you always name it.

## Installation

```bash
composer require tiny-blocks/time
```

## How to use

| Type        | Represents                                      | Example                     |
|-------------|-------------------------------------------------|-----------------------------|
| `Instant`   | A moment in UTC.                                | `2026-02-17T10:30:00+00:00` |
| `Duration`  | A quantity of time in whole seconds.            | 90 minutes                  |
| `Period`    | The interval between two instants.              | From 10:00 to 11:00         |
| `LocalDate` | A calendar date, without time or timezone.      | `2026-02-17`                |
| `TimeOfDay` | An hour and a minute, without date or timezone. | `08:30`                     |
| `DayOfWeek` | A day of the week.                              | Tuesday                     |
| `Timezone`  | An IANA timezone identifier.                    | `America/Sao_Paulo`         |
| `Elapsed`   | A measured interval in nanoseconds.             | 1.5 milliseconds            |

### Instant

A single moment, always in UTC with microsecond precision.

#### Creating

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$now = Instant::now();
$epoch = Instant::fromUnixSeconds(seconds: 0);
$stored = Instant::fromString(value: '2026-02-17 08:27:21.106011');
$received = Instant::fromString(value: '2026-02-17T13:30:00-03:00');

$epoch->toIso8601();    # 1970-01-01T00:00:00+00:00
$stored->toIso8601();   # 2026-02-17T08:27:21+00:00
$received->toIso8601(); # 2026-02-17T16:30:00+00:00
```

`fromString` reads two formats. Any other text raises `InvalidInstant`.

| Format                                          | Example                                             |
|-------------------------------------------------|-----------------------------------------------------|
| RFC 3339, with `Z` or an offset                 | `2026-02-17T10:30:00Z`, `2026-02-17T13:30:00-03:00` |
| Database, without an offset, always read as UTC | `2026-02-17 08:27:21`, `2026-02-17 08:27:21.106011` |

The fraction of a second is optional. Digits after the sixth are dropped, not rounded. The latest moment is
`9999-12-31T23:59:59.999999+00:00`, and going past it raises `InvalidInstant`.

#### Formatting and converting

`toIso8601` writes whole seconds by default. Pass a `Precision` to include the fraction.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097+00:00');

$instant->toIso8601();                                   # 2026-02-17T10:30:00+00:00
$instant->toIso8601(precision: Precision::Milliseconds); # 2026-02-17T10:30:00.272+00:00
$instant->toIso8601(precision: Precision::Microseconds); # 2026-02-17T10:30:00.272097+00:00
$instant->toUnixSeconds();                               # 1771324200
$instant->toDateTimeImmutable()->format('d/m/Y H:i');    # 17/02/2026 10:30
```

The `DateTimeImmutable` is in UTC and keeps the microseconds.

#### Adding and subtracting

`plus` and `minus` shift by an exact [Duration](#duration). `plusMonths`, `minusMonths`, `plusYears` and `minusYears`
shift the calendar date and keep the time of day.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

$instant = Instant::fromString(value: '2026-01-31T10:00:00+00:00');
$newYork = Timezone::from(identifier: 'America/New_York');

$instant->plus(duration: Duration::fromMinutes(minutes: 30))->toIso8601(); # 2026-01-31T10:30:00+00:00
$instant->minus(duration: Duration::fromHours(hours: 2))->toIso8601();     # 2026-01-31T08:00:00+00:00
$instant->plusMonths(months: 1)->toIso8601();                              # 2026-02-28T10:00:00+00:00
$instant->plusMonths(months: 2, zone: $newYork)->toIso8601();              # 2026-03-31T09:00:00+00:00
$instant->minusYears(years: 1)->toIso8601();                               # 2025-01-31T10:00:00+00:00
```

The day is reduced to the last day of a shorter month. The calendar is UTC unless you pass a `zone`. With a zone, the
wall clock of that zone is kept across daylight saving time, so the hour in UTC may change, as in the example.

When the shifted time does not exist because the clocks went forward, it moves forward by the same gap. When it happens
twice because the clocks went back, the result keeps the offset of the original instant, or is the earlier one when
neither has that offset.

#### Comparing and measuring

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$start = Instant::fromString(value: '2026-02-17T10:00:00+00:00');
$end = Instant::fromString(value: '2026-02-17T11:30:00+00:00');

$start->isBefore(other: $end);                   # true
$start->isAfter(other: $end);                    # false
$start->isBeforeOrEqual(other: $end);            # true
$start->isAfterOrEqual(other: $end);             # false
$start->durationUntil(other: $end)->toMinutes(); # 90
$end->durationUntil(other: $start)->toMinutes(); # 90
```

`durationUntil` is the distance in either direction, so it is never negative. It counts whole seconds and drops an
unfinished one. Compare first when the order matters.

### Duration

A quantity of time in whole seconds, never negative. It has no start and no end.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;

$meeting = Duration::fromMinutes(minutes: 90);
$slot = Duration::fromMinutes(minutes: 30);

$meeting->plus(other: $slot)->toHours();    # 2
$meeting->minus(other: $slot)->toMinutes(); # 60
$meeting->divide(other: $slot);             # 3
$meeting->isGreaterThan(other: $slot);      # true
```

| Method                                                                      | Result                                                    |
|-----------------------------------------------------------------------------|-----------------------------------------------------------|
| `zero()`                                                                    | No time.                                                  |
| `fromSeconds()`, `fromMinutes()`, `fromHours()`, `fromDays()`               | Each takes an `int`. A day is always 24 hours.            |
| `plus(Duration $other)`, `minus(Duration $other)`                           | A new `Duration`.                                         |
| `divide(Duration $other)`                                                   | How many times the other fits, as an `int`, truncated.    |
| `isZero()`, `isLessThan(Duration $other)`, `isGreaterThan(Duration $other)` | `bool`.                                                   |
| `toSeconds()`, `toMinutes()`, `toHours()`, `toDays()`                       | The total in that unit, truncated. 90 minutes are 1 hour. |

A negative value, a subtraction below zero, a division by zero and a total beyond the highest integer raise
`InvalidSeconds`.

### Period

The interval between two instants. The start is part of it and the end is not.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

$ten = Instant::fromString(value: '2026-02-17T10:00:00+00:00');
$eleven = Instant::fromString(value: '2026-02-17T11:00:00+00:00');

$first = Period::from(from: $ten, to: $eleven);
$second = Period::startingAt(from: $eleven, duration: Duration::fromMinutes(minutes: 30));

$first->contains(instant: $ten);      # true
$first->contains(instant: $eleven);   # false
$first->overlapsWith(other: $second); # false
$first->duration()->toMinutes();      # 60
$second->to->toIso8601();             # 2026-02-17T11:30:00+00:00
```

The bounds are the public properties `from` and `to`. A start that is not before the end, or a zero duration, raises
`InvalidPeriod`.

### LocalDate

A calendar date without time and without timezone, for birthdays, due dates and holidays. It goes from year 1 to 9999.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::of(year: 2026, month: 5, day: 23);
$dueDate = LocalDate::fromString(value: '2026-06-10');

$date->year();                    # 2026
$date->month();                   # 5
$date->dayOfMonth();              # 23
$date->dayOfWeek()->name;         # Saturday
$date->toIso8601();               # 2026-05-23
$date->isBefore(other: $dueDate); # true
```

`isAfter`, `isBeforeOrEqual` and `isAfterOrEqual` compare in the same way. `fromString` accepts only `YYYY-MM-DD`. A
date that does not exist, such as February 30, raises `InvalidLocalDate`.

#### Shifting a date

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\LocalDate;

$date = LocalDate::of(year: 2026, month: 1, day: 31);

$date->plusDays(days: 10)->toIso8601();     # 2026-02-10
$date->minusDays(days: 30)->toIso8601();    # 2026-01-01
$date->plusMonths(months: 1)->toIso8601();  # 2026-02-28
$date->minusMonths(months: 2)->toIso8601(); # 2025-11-30
$date->plusYears(years: 2)->toIso8601();    # 2028-01-31
$date->minusYears(years: 1)->toIso8601();   # 2025-01-31
```

The day is reduced to the last day of a shorter month. For this reason, adding a month and then subtracting it may not
return the original date. For monthly due dates, always count from the first date, not from the previous result.

A shift outside the years 1 to 9999 raises `InvalidLocalDate`.

#### Converting between dates and instants

A date and an instant convert into each other only in a timezone.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;

$saoPaulo = Timezone::from(identifier: 'America/Sao_Paulo');
$instant = Instant::fromString(value: '2026-06-15T01:30:00+00:00');

$date = $instant->toLocalDate(zone: $saoPaulo);

$date->toIso8601();                                                       # 2026-06-14
$instant->toTimeOfDay(zone: $saoPaulo)->toString();                       # 22:30
$date->atTime(time: TimeOfDay::midnight(), zone: $saoPaulo)->toIso8601(); # 2026-06-14T03:00:00+00:00

$today = LocalDate::today(zone: $saoPaulo);
```

Daylight saving time affects `atTime` in two cases. A time that does not exist, because the clocks went forward, moves
forward by the same gap. A time that happens twice, because the clocks went back, gives the earlier moment.

### TimeOfDay

An hour and a minute, from 00:00 to 23:59, without date and without timezone. Use it for opening hours and schedules.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\TimeOfDay;

$opensAt = TimeOfDay::from(hour: 8, minute: 30);
$closesAt = TimeOfDay::fromString(value: '18:00:00');

$opensAt->hour;                                         # 8
$opensAt->minute;                                       # 30
$opensAt->toString();                                   # 08:30
$opensAt->isBefore(other: $closesAt);                   # true
$opensAt->durationUntil(other: $closesAt)->toMinutes(); # 570
```

| Method                                                             | Result                                                             |
|--------------------------------------------------------------------|--------------------------------------------------------------------|
| `from(int $hour, int $minute)`                                     | Raises `InvalidTimeOfDay` when out of range.                       |
| `fromString(string $value)`                                        | Reads `HH:MM` and `HH:MM:SS`. Seconds are discarded.               |
| `fromInstant(Instant $instant)`                                    | Always in UTC. For another timezone, use `Instant::toTimeOfDay()`. |
| `midnight()`, `noon()`                                             | `00:00` and `12:00`.                                               |
| `isBefore()`, `isAfter()`, `isBeforeOrEqual()`, `isAfterOrEqual()` | `bool`. Each takes another `TimeOfDay`.                            |
| `durationUntil(TimeOfDay $other)`                                  | The other must be later, or it raises `InvalidTimeOfDay`.          |
| `toDuration()`                                                     | The `Duration` since `00:00`.                                      |
| `toMinutesSinceMidnight()`                                         | The minutes since `00:00`.                                         |
| `toString()`                                                       | `HH:MM`.                                                           |

`durationUntil` does not cross midnight, so it does not measure from 22:00 to 06:00.

### DayOfWeek

An enum that follows ISO 8601, from `Monday` with value 1 to `Sunday` with value 7.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\DayOfWeek;
use TinyBlocks\Time\Instant;

$instant = Instant::fromString(value: '2026-02-17T10:30:00+00:00');
$day = DayOfWeek::fromInstant(instant: $instant);

$day->name;                                              # Tuesday
$day->value;                                             # 2
$day->isWeekday();                                       # true
$day->isWeekend();                                       # false
DayOfWeek::Friday->distanceTo(other: DayOfWeek::Monday); # 3
```

`fromInstant` uses the day in UTC. For another timezone, use `$instant->toLocalDate(zone: $zone)->dayOfWeek()`.
`distanceTo` counts the days forward, from 0 to 6.

### Timezone

A valid [IANA timezone](https://www.iana.org/time-zones) identifier.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezone;

$timezone = Timezone::from(identifier: 'America/Sao_Paulo');

$timezone->value;                       # America/Sao_Paulo
$timezone->toString();                  # America/Sao_Paulo
$timezone->toDateTimeZone()->getName(); # America/Sao_Paulo
Timezone::utc()->value;                 # UTC
```

An offset such as `+03:00`, an abbreviation such as `PDT` and an identifier in another case raise `InvalidTimezone`.
Former names such as `Asia/Calcutta` are accepted and kept, but they are not equal to the current name `Asia/Kolkata`.

### Timezones

An immutable collection of `Timezone`, for example the ones your application supports.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Timezones;

$supported = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');

$supported->contains(iana: 'Asia/Tokyo');                       # true
$supported->findByIdentifierOrUtc(iana: 'Europe/Paris')->value; # UTC
$supported->toStrings();                                        # ["America/Sao_Paulo","Asia/Tokyo"]
```

| Method                                | Result                                                          |
|---------------------------------------|-----------------------------------------------------------------|
| `from(Timezone ...$timezones)`        | Creates the collection from objects.                            |
| `fromStrings(string ...$identifiers)` | Raises `InvalidTimezone` if any identifier is not valid.        |
| `all()`                               | The list of `Timezone`.                                         |
| `count()`                             | The number of timezones.                                        |
| `contains(string $iana)`              | `bool`.                                                         |
| `findByIdentifier(string $iana)`      | The `Timezone`, or `null`.                                      |
| `findByIdentifierOrUtc(string $iana)` | The `Timezone`, or UTC, even when UTC is not in the collection. |
| `toStrings()`                         | The list of identifiers.                                        |

### WallClock

A source of the current moment. Receive a `WallClock` instead of calling `Instant::now()`, and a test can choose the
moment. `SystemWallClock` is the implementation for production.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;
use TinyBlocks\Time\SystemWallClock;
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

$production = new SystemWallClock();
$test = new FixedWallClock(moment: Instant::fromString(value: '2026-02-17T10:30:00+00:00'));

$test->now()->toIso8601(); # 2026-02-17T10:30:00+00:00
```

### Stopwatch

Measures how long code takes. It reads a `MonotonicClock`, which never moves backward when the system clock is adjusted.
Do not measure with two calls to `Instant::now()`, because the system clock can change between them.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Stopwatch;
use TinyBlocks\Time\SystemMonotonicClock;

$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());

usleep(1500);

$elapsed = $stopwatch->elapsed();

$elapsed->nanoseconds;      # 1562345, for example
$elapsed->toMilliseconds(); # 1.56, for example
```

`elapsed()` does not stop the stopwatch. Each call measures from the same start. `toMilliseconds()` rounds to two
decimal places.

| Type                                         | Purpose                                                                    |
|----------------------------------------------|----------------------------------------------------------------------------|
| `MonotonicClock`                             | The contract, with `nanoseconds()`. Implement it to control time in tests. |
| `SystemMonotonicClock`                       | The implementation for production.                                         |
| `Elapsed::fromNanoseconds(int $nanoseconds)` | Creates an `Elapsed` from an interval you already have.                    |

A value of `nanoseconds()` is not a date. Only the difference between two readings of the same clock has a meaning.

### Equality

Values are compared by content with `equals`, never by instance. `hashCode` returns the same text for equal values, so
it can be an array key.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$utc = Instant::fromString(value: '2026-02-17T08:27:21+00:00');
$saoPaulo = Instant::fromString(value: '2026-02-17T05:27:21-03:00');

$utc->equals(other: $saoPaulo);             # true
$utc->hashCode() === $saoPaulo->hashCode(); # true
```

Every type in the table of [How to use](#how-to-use) has both methods, except `DayOfWeek`, an enum that you compare with
`===`. The microseconds count in the comparison of an `Instant`, even when `toIso8601()` does not show them.

### JSON and mapper

`json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library, write the
same form.

| Type        | JSON                                                                    |
|-------------|-------------------------------------------------------------------------|
| `Instant`   | `"2026-02-17T10:30:00+00:00"`                                           |
| `LocalDate` | `"2026-02-17"`                                                          |
| `TimeOfDay` | `{"hour":10,"minute":30}`                                               |
| `Duration`  | `1800`, in seconds                                                      |
| `Period`    | `{"from":"2026-02-17T10:00:00+00:00","to":"2026-02-17T11:00:00+00:00"}` |
| `DayOfWeek` | `2`, from 1 (Monday) to 7 (Sunday)                                      |
| `Timezone`  | `"America/Sao_Paulo"`                                                   |
| `Timezones` | `{"timezones":["UTC","Asia/Tokyo"]}`                                    |
| `Elapsed`   | `1500000`, in nanoseconds                                               |

An `Instant` loses its fraction of a second in this form. To keep it in the mapper, register a codec with microseconds.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;

final readonly class Event
{
    public function __construct(public string $name, public Instant $occurredAt)
    {
    }
}

$source = '{"name":"launch","occurredAt":"2026-02-17T10:30:00.123456+00:00"}';

$mapper = Mapper::create();
$mapper->toJson(source: $mapper->toObject(type: Event::class, source: $source));
# {"name":"launch","occurredAt":"2026-02-17T10:30:00+00:00"}

$precise = $mapper->withMapping(
    type: Instant::class,
    mapping: Codec::from(
        decode: static fn(string $value): Instant => Instant::fromString(value: $value),
        encode: static fn(Instant $instant): string => $instant->toIso8601(precision: Precision::Microseconds)
    )
);
$precise->toJson(source: $precise->toObject(type: Event::class, source: $source));
# {"name":"launch","occurredAt":"2026-02-17T10:30:00.123456+00:00"}
```

When the mapper reads, it validates `Instant` and `LocalDate`. It fills `Duration`, `Period`, `TimeOfDay` and `Timezone`
without the checks of their factories, so an hour of 99 passes. For input you do not trust, read the plain values and
call the factories. The mapper cannot read `Timezones`. Use `Timezones::fromStrings()`.

### Exceptions

All of them are in `TinyBlocks\Time\Exceptions` and extend `InvalidArgumentException`.

| Exception          | Raised when                                                                        |
|--------------------|------------------------------------------------------------------------------------|
| `InvalidInstant`   | A text is not a moment, or the moment is out of range.                             |
| `InvalidLocalDate` | A date does not exist or is outside the years 1 to 9999.                           |
| `InvalidPeriod`    | A period would have its start at or after its end.                                 |
| `InvalidSeconds`   | A duration would be negative or too large, or is divided by zero.                  |
| `InvalidTimeOfDay` | A time is malformed or out of range, or `durationUntil` receives a time not later. |
| `InvalidTimezone`  | An identifier is not an IANA timezone.                                             |

## FAQ

### 01. How do I create an Instant from a DateTimeImmutable or a PSR-20 clock?

Format it with the microseconds and the offset, and give the text to `fromString`. Wrap this line in a `WallClock` to
use a PSR-20 clock.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Instant;

$dateTime = new DateTimeImmutable('2026-02-17 10:30:00.5', new DateTimeZone('America/Sao_Paulo'));

Instant::fromString(value: $dateTime->format('Y-m-d\TH:i:s.uP'))->toIso8601(); # 2026-02-17T13:30:00+00:00
```

### 02. How do I store an Instant in a database column?

Write it in UTC with `$instant->toDateTimeImmutable()->format('Y-m-d H:i:s.u')`, and read the column back with
`Instant::fromString()`. The column needs six fraction digits, such as `DATETIME(6)` in MySQL, or the microseconds are
lost. If the database converts timestamps to the timezone of the session, set the session to UTC.

### 03. Is adding one day the same as adding 24 hours?

Not when the clocks change. `Duration::fromDays(days: 1)` is always 24 hours. To keep the wall clock, shift the date
with `LocalDate::plusDays()` and return to an instant with `atTime()` in the timezone.

## License

**Time** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
