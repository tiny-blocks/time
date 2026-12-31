# Time

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/time/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Instant](#instant)
        - [now](#now)
        - [fromString](#fromstring)
        - [fromUnixSeconds](#fromunixseconds)
        - [fromDateTime](#fromdatetime)
        - [plus and minus](#plus-and-minus)
        - [plusMonths and plusYears](#plusmonths-and-plusyears)
        - [Comparing instants](#comparing-instants)
        - [compareTo](#compareto)
        - [durationUntil](#durationuntil)
        - [toLocalDate and toTimeOfDay](#tolocaldate-and-totimeofday)
        - [toIso8601](#toiso8601)
        - [toUnixSeconds and toDateTimeImmutable](#tounixseconds-and-todatetimeimmutable)
        - [Storing in a database](#storing-in-a-database)
        - [toHttpDate and tryFromHttpDate](#tohttpdate-and-tryfromhttpdate)
    + [Duration](#duration)
        - [Creating durations](#creating-durations)
        - [plus and minus](#plus-and-minus-1)
        - [divide](#divide)
        - [Comparing durations](#comparing-durations)
        - [Converting durations](#converting-durations)
    + [Period](#period)
        - [from](#from)
        - [startingAt](#startingat)
        - [contains](#contains)
        - [overlapsWith](#overlapswith)
        - [duration](#duration-1)
    + [LocalDate](#localdate)
        - [of](#of)
        - [fromString](#fromstring-1)
        - [today](#today)
        - [Reading the parts](#reading-the-parts)
        - [plusDays and minusDays](#plusdays-and-minusdays)
        - [Shifting months and years](#shifting-months-and-years)
        - [atTime](#attime)
        - [startOfDay](#startofday)
        - [Comparing dates](#comparing-dates)
        - [daysUntil](#daysuntil)
    + [TimeOfDay](#timeofday)
        - [from](#from-1)
        - [fromString](#fromstring-2)
        - [fromInstant](#frominstant)
        - [midnight and noon](#midnight-and-noon)
        - [Comparing times](#comparing-times)
        - [durationUntil](#durationuntil-1)
        - [Converting times](#converting-times)
    + [DayOfWeek](#dayofweek)
        - [fromInstant](#frominstant-1)
        - [isWeekday and isWeekend](#isweekday-and-isweekend)
        - [distanceTo](#distanceto)
    + [Timezone](#timezone)
        - [from](#from-2)
        - [utc](#utc)
        - [local](#local)
        - [toDateTimeZone](#todatetimezone)
    + [Timezones](#timezones)
        - [from and fromStrings](#from-and-fromstrings)
        - [ofCountry](#ofcountry)
        - [contains](#contains-1)
        - [findByIdentifier](#findbyidentifier)
        - [findByIdentifierOrUtc](#findbyidentifierorutc)
        - [Reading the collection](#reading-the-collection)
    + [Current moment](#current-moment)
        - [WallClock](#wallclock)
        - [FixedWallClock](#fixedwallclock)
        - [Adapting a PSR-20 clock](#adapting-a-psr-20-clock)
    + [Reading and writing text](#reading-and-writing-text)
        - [DateTimeText](#datetimetext)
        - [CalendarInterval](#calendarinterval)
    + [Measuring](#measuring)
        - [Stopwatch](#stopwatch)
        - [Elapsed](#elapsed)
        - [MonotonicClock](#monotonicclock)
        - [ScriptedMonotonicClock](#scriptedmonotonicclock)
    + [Waiting](#waiting)
        - [Sleeper](#sleeper)
        - [Deadline](#deadline)
    + [Equality](#equality)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Serializing](#serializing)
        - [JSON](#json)
        - [Mapper](#mapper)
        - [Keeping microseconds](#keeping-microseconds)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Models time as immutable value objects for PHP. Each concept has its own type: a moment, a quantity of time, an
interval, a date, a time of day, a day of the week, and a timezone. Code states which one it means, and invalid values
are refused when they are created.

Moments are always kept in UTC with microsecond precision. A timezone is used only where a calendar date or a wall clock
is involved, and you name it.

Documentation: [tiny-blocks.github.io/time](https://tiny-blocks.github.io/time/)

## Installation

```bash
composer require tiny-blocks/time
```

## How to use

A date and a time of day become a moment in a timezone, and a moment with a duration becomes a period. Every operation
returns a new object and leaves the original as it is.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\Period;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;

$saoPaulo = Timezone::from(identifier: 'America/Sao_Paulo');
$date = LocalDate::fromString(value: '2026-06-15');
$startsAt = $date->atTime(time: TimeOfDay::from(hour: 9, minute: 30), zone: $saoPaulo);
$meeting = Period::startingAt(from: $startsAt, duration: Duration::fromMinutes(minutes: 90));

$startsAt->toIso8601();                                                          # 2026-06-15T12:30:00+00:00
$meeting->to->toTimeOfDay(zone: $saoPaulo)->toString();                          # 11:00
$meeting->contains(instant: Instant::fromString(value: '2026-06-15T13:00:00Z')); # true
```

The short examples below use the classes of the same namespace, `TinyBlocks\Time`.

| Type                      | Represents                                      | Example                     |
|---------------------------|-------------------------------------------------|-----------------------------|
| [`Instant`](#instant)     | A moment in UTC.                                | `2026-02-17T10:30:00+00:00` |
| [`Duration`](#duration)   | A quantity of time in whole seconds.            | 90 minutes                  |
| [`Period`](#period)       | The interval between two instants.              | From 10:00 to 11:00         |
| [`LocalDate`](#localdate) | A calendar date, without time or timezone.      | `2026-02-17`                |
| [`TimeOfDay`](#timeofday) | An hour and a minute, without date or timezone. | `08:30`                     |
| [`DayOfWeek`](#dayofweek) | A day of the week.                              | Tuesday                     |
| [`Timezone`](#timezone)   | An IANA timezone identifier.                    | `America/Sao_Paulo`         |
| [`Elapsed`](#elapsed)     | A measured interval in nanoseconds.             | 1.5 milliseconds            |

The exceptions of the library are in `TinyBlocks\Time\Exceptions` and extend `InvalidArgumentException`.

### Instant

A single moment, always in UTC with microsecond precision. The latest one is `9999-12-31T23:59:59.999999+00:00`, and an
operation that would go past it raises `InvalidInstant`.

#### now

Returns the current moment. In code that you test, prefer a [WallClock](#wallclock).

```php
Instant::now()->toIso8601(); # 2026-02-17T10:30:00+00:00, for example
```

#### fromString

Reads a text in one of two formats and converts it to UTC.

```php
Instant::fromString(value: '2026-02-17T13:30:00-03:00')->toIso8601();  # 2026-02-17T16:30:00+00:00
Instant::fromString(value: '2026-02-17 08:27:21.106011')->toIso8601(); # 2026-02-17T08:27:21+00:00
```

| Format                                          | Example                                                |
|-------------------------------------------------|--------------------------------------------------------|
| RFC 3339, with `Z` or an offset of up to 23:59  | `2026-02-17T10:30:00Z`, `2026-02-17T13:30:00-03:00`    |
| Database. Without an offset, it is read as UTC. | `2026-02-17 08:27:21`, `2026-02-17 08:27:21.106011+00` |

The fraction of a second is optional. Digits after the sixth are dropped, not rounded.

Raises `InvalidInstant` when the text cannot be read, or is not a real date and time. `tryFromString` returns `null`
instead.

#### fromUnixSeconds

Creates an instant from a Unix timestamp in seconds. A negative number is a moment before 1970.

```php
Instant::fromUnixSeconds(seconds: 0)->toIso8601(); # 1970-01-01T00:00:00+00:00
```

#### fromDateTime

Creates an instant from a native date-time, such as a `DateTimeImmutable`, in any timezone. The microseconds are kept.

```php
$dateTime = new DateTimeImmutable('2026-02-17 10:30:00.5', new DateTimeZone('America/Sao_Paulo'));
Instant::fromDateTime(dateTime: $dateTime)->toIso8601(); # 2026-02-17T13:30:00+00:00
```

#### plus and minus

Shift the instant by an exact [Duration](#duration).

```php
$instant = Instant::fromString(value: '2026-02-17T10:00:00Z');
$instant->plus(duration: Duration::fromMinutes(minutes: 30))->toIso8601(); # 2026-02-17T10:30:00+00:00
$instant->minus(duration: Duration::fromHours(hours: 2))->toIso8601();     # 2026-02-17T08:00:00+00:00
```

`minus` also raises `InvalidInstant` when the result is before the lowest Unix timestamp that an integer holds.

#### plusMonths and plusYears

Shift the calendar date and keep the time of day. `minusMonths` and `minusYears` shift backward. The day is reduced to
the last day of a shorter month.

```php
$instant = Instant::fromString(value: '2026-01-31T10:00:00Z');
$instant->plusMonths(months: 1)->toIso8601(); # 2026-02-28T10:00:00+00:00
$instant->minusYears(years: 1)->toIso8601();  # 2025-01-31T10:00:00+00:00
```

The calendar is UTC unless you pass a `zone`. With a zone, the wall clock of that zone is kept across daylight saving
time, so the hour in UTC may change:

```php
$instant = Instant::fromString(value: '2026-01-31T10:00:00Z');
$newYork = Timezone::from(identifier: 'America/New_York');
$instant->plusMonths(months: 2, zone: $newYork)->toIso8601(); # 2026-03-31T09:00:00+00:00
```

| The shifted time in the zone          | Result                                                                           |
|---------------------------------------|----------------------------------------------------------------------------------|
| Does not exist, the clocks go forward | Moves forward by the same gap, as in [atTime](#attime).                          |
| Happens twice, the clocks go back     | Keeps the offset of the original instant, or is the earlier when neither has it. |

Raises `InvalidLocalDate` when the shifted date is outside the years 1 to 9999.

#### Comparing instants

| Method                    | True when this instant is             |
|---------------------------|---------------------------------------|
| `isBefore(other:)`        | Before the other.                     |
| `isAfter(other:)`         | After the other.                      |
| `isBeforeOrEqual(other:)` | Before the other, or the same moment. |
| `isAfterOrEqual(other:)`  | After the other, or the same moment.  |

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$start->isBefore(other: Instant::fromString(value: '2026-02-17T11:30:00Z')); # true
```

#### compareTo

Returns a negative number, zero, or a positive number when this instant is before, the same moment as, or after the
other. Use it to sort.

```php
$instants = [Instant::fromUnixSeconds(seconds: 60), Instant::fromUnixSeconds(seconds: 0)];
usort($instants, static fn(Instant $left, Instant $right): int => $left->compareTo(other: $right));
$instants[0]->toUnixSeconds(); # 0
```

#### durationUntil

Returns the distance to another instant as a [Duration](#duration). It is never negative, whatever the order of the two,
so compare first when the order matters. An unfinished second is dropped.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$end = Instant::fromString(value: '2026-02-17T11:30:00.900000Z');
$end->durationUntil(other: $start)->toSeconds(); # 5400
```

Raises `InvalidSeconds` when the distance does not fit an integer.

#### toLocalDate and toTimeOfDay

Give the calendar date and the wall clock of a timezone at this instant. The seconds are discarded in the time of day.

```php
$instant = Instant::fromString(value: '2026-06-15T01:30:00Z');
$instant->toLocalDate(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601(); # 2026-06-14
$instant->toTimeOfDay(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toString();  # 22:30
```

When the clocks go back, two instants one hour apart give the same time of day.

`toLocalDate` raises `InvalidLocalDate` when the date is outside the years 1 to 9999.

#### toIso8601

Writes the instant as text in UTC, in whole seconds by default. Pass a `Precision` to include the fraction.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toIso8601();                                   # 2026-02-17T10:30:00+00:00
$instant->toIso8601(precision: Precision::Microseconds); # 2026-02-17T10:30:00.272097+00:00
```

| `Precision`    | Fraction  | Use it for                                                 |
|----------------|-----------|------------------------------------------------------------|
| `Seconds`      | None.     | People, and services without fractions. It is the default. |
| `Milliseconds` | 3 digits. | Readers limited to milliseconds, such as JavaScript.       |
| `Microseconds` | 6 digits. | Text that must be read back as an equal instant.           |

The digits left out are dropped, not rounded.

Pass a `Timezone` to write the wall clock and the offset of a place instead of UTC.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00Z');
$instant->toIso8601(zone: Timezone::from(identifier: 'America/Sao_Paulo')); # 2026-02-17T07:30:00-03:00
```

#### toUnixSeconds and toDateTimeImmutable

Convert to a Unix timestamp, without the fraction, and to a native `DateTimeImmutable` in UTC that keeps the
microseconds. `toUnixMicroseconds` returns the timestamp in microseconds.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toUnixSeconds();                                # 1771324200
$instant->toDateTimeImmutable()->format('d/m/Y H:i:s.u'); # 17/02/2026 10:30:00.272097
```

#### Storing in a database

Write the instant with `toDatabaseText`, always in UTC, and read the column back with `fromString`.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toDatabaseText(); # 2026-02-17 10:30:00.272097
```

**The column needs six fraction digits, such as `DATETIME(6)` in MySQL, or the microseconds are lost.** If the database
converts timestamps to the timezone of the session, set the session to UTC. **For a column with a timezone, such as
`TIMESTAMPTZ`, write [`toIso8601`](#toiso8601) with `Precision::Microseconds` instead, because this text has no
offset.**

#### toHttpDate and tryFromHttpDate

Write and read the date of an HTTP header, such as `Expires` and `Retry-After`.

```php
$now = Instant::fromString(value: '2026-02-17T10:30:00Z');
$now->toHttpDate(); # Tue, 17 Feb 2026 10:30:00 GMT

$retryAt = Instant::tryFromHttpDate(now: $now, value: 'Tuesday, 17-Feb-26 10:30:05 GMT');
$retryAt->toIso8601(); # 2026-02-17T10:30:05+00:00
```

`tryFromHttpDate` reads the three forms of [RFC 9110](https://www.rfc-editor.org/rfc/rfc9110#section-5.6.7) and returns
`null` for any other text. The current moment decides the century of a year written with two digits.

### Duration

A quantity of time in whole seconds, never negative. It has no start and no end.

#### Creating durations

| Method                  | Creates                                       |
|-------------------------|-----------------------------------------------|
| `zero()`                | No time.                                      |
| `fromSeconds(seconds:)` | That number of seconds.                       |
| `fromMinutes(minutes:)` | That number of minutes.                       |
| `fromHours(hours:)`     | That number of hours.                         |
| `fromDays(days:)`       | That number of days, always of 24 hours each. |

```php
Duration::fromMinutes(minutes: 90)->toSeconds(); # 5400
```

Raises `InvalidSeconds` when the number is negative, or the total does not fit an integer.

#### plus and minus

Add and subtract another duration.

```php
$meeting = Duration::fromMinutes(minutes: 90);
$meeting->plus(other: Duration::fromMinutes(minutes: 30))->toMinutes();  # 120
$meeting->minus(other: Duration::fromMinutes(minutes: 30))->toMinutes(); # 60
```

`minus` raises `InvalidSeconds` when the other is longer, and `plus` when the sum does not fit an integer.

#### divide

Returns how many whole times the other duration fits in this one.

```php
Duration::fromMinutes(minutes: 100)->divide(other: Duration::fromMinutes(minutes: 30)); # 3
```

Raises `InvalidSeconds` when the other is zero.

#### Comparing durations

`isLessThan`, `isGreaterThan`, and [compareTo](#compareto) compare with another duration, and `isZero` tells whether
there is no time.

```php
$short = Duration::fromMinutes(minutes: 15);
$short->isLessThan(other: Duration::fromHours(hours: 2)); # true
$short->isZero();                                         # false
```

#### Converting durations

`toSeconds`, `toMinutes`, `toHours`, and `toDays` each return the whole duration in that unit. An unfinished unit is
dropped.

```php
Duration::fromMinutes(minutes: 90)->toHours(); # 1
Duration::fromMinutes(minutes: 90)->toDays();  # 0
```

### Period

The interval between two instants. The start is part of it, and the end is not. Both are public properties, `from` and
`to`.

#### from

Creates a period from its two bounds.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::from(from: $start, to: Instant::fromString(value: '2026-02-17T11:00:00Z'));
$period->to->toIso8601(); # 2026-02-17T11:00:00+00:00
```

Raises `InvalidPeriod` when the start is not before the end.

#### startingAt

Creates a period from its start and its length.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::startingAt(from: $start, duration: Duration::fromMinutes(minutes: 90));
$period->to->toIso8601(); # 2026-02-17T11:30:00+00:00
```

Raises `InvalidPeriod` when the duration is zero.

#### contains

Tells whether an instant is in the period.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::startingAt(from: $start, duration: Duration::fromHours(hours: 1));
[$period->contains(instant: $period->from), $period->contains(instant: $period->to)]; # [true, false]
```

#### overlapsWith

Tells whether two periods share any time. A period that starts exactly when the other ends does not overlap it.

```php
$first = Period::startingAt(from: Instant::fromUnixSeconds(seconds: 0), duration: Duration::fromHours(hours: 1));
$second = Period::startingAt(from: $first->to, duration: Duration::fromHours(hours: 1));
$first->overlapsWith(other: $second); # false
```

#### duration

Returns the length of the period, by the rules of [durationUntil](#durationuntil).

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::from(from: $start, to: Instant::fromString(value: '2026-02-17T11:00:00Z'));
$period->duration()->toMinutes(); # 60
```

### LocalDate

A calendar date without time and without timezone, for birthdays, due dates, and holidays. It goes from year 1 to 9999,
and a date that is outside this range or does not exist, such as February 30, raises `InvalidLocalDate`.

#### of

Creates a date from the year, the month, and the day.

```php
LocalDate::of(year: 2026, month: 5, day: 23)->toIso8601(); # 2026-05-23
```

#### fromString

Reads a date in the format `YYYY-MM-DD`. Any other format raises `InvalidLocalDate`, and `tryFromString` returns
`null` instead.

```php
LocalDate::fromString(value: '2026-05-23')->dayOfMonth(); # 23
```

#### today

Returns the current date in a timezone. Two timezones can have different dates at the same moment.

```php
LocalDate::today(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601(); # 2026-05-23, for example
```

#### Reading the parts

| Method         | For `2026-05-23`                                 |
|----------------|--------------------------------------------------|
| `year()`       | `2026`                                           |
| `month()`      | `5`                                              |
| `dayOfMonth()` | `23`                                             |
| `dayOfWeek()`  | `DayOfWeek::Saturday`, a [DayOfWeek](#dayofweek) |
| `toIso8601()`  | `2026-05-23`                                     |

#### plusDays and minusDays

Shift the date by a number of days. In this and in the next shifts, a negative number goes in the opposite direction.

```php
$date = LocalDate::of(year: 2026, month: 5, day: 23);
$date->plusDays(days: 10)->toIso8601();  # 2026-06-02
$date->minusDays(days: 30)->toIso8601(); # 2026-04-23
```

#### Shifting months and years

`plusMonths`, `minusMonths`, `plusYears`, and `minusYears` keep the day, or reduce it to the last day of a shorter
month.

```php
$date = LocalDate::of(year: 2026, month: 1, day: 31);
$date->plusMonths(months: 1)->toIso8601();                         # 2026-02-28
$date->plusMonths(months: 1)->minusMonths(months: 1)->toIso8601(); # 2026-01-28
```

As the second line shows, going back may not return the original date. For monthly due dates, always count from the
first date, not from the previous result.

#### atTime

Turns the date and a [time of day](#timeofday) into an [Instant](#instant), in a timezone. It is the inverse of
[toLocalDate](#tolocaldate-and-totimeofday).

```php
$date = LocalDate::of(year: 2026, month: 3, day: 8);
$newYork = Timezone::from(identifier: 'America/New_York');
$date->atTime(time: TimeOfDay::from(hour: 2, minute: 30), zone: $newYork)->toIso8601(); # 2026-03-08T07:30:00+00:00
```

Daylight saving time matters in two cases:

| The time in that date                 | Result                                                              |
|---------------------------------------|---------------------------------------------------------------------|
| Does not exist, the clocks go forward | Moves forward by the same gap. In the example, 02:30 becomes 03:30. |
| Happens twice, the clocks go back     | The earlier moment.                                                 |

Raises `InvalidInstant` when the moment is after the year 9999 in UTC.

#### startOfDay

Returns the midnight of the date in a timezone, the same as [atTime](#attime) with `TimeOfDay::midnight()`.

```php
$date = LocalDate::of(year: 2018, month: 11, day: 4);
$date->startOfDay(zone: Timezone::from(identifier: 'America/New_York'))->toIso8601();  # 2018-11-04T04:00:00+00:00
$date->startOfDay(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601(); # 2018-11-04T03:00:00+00:00
```

On that date the clocks of São Paulo went from 23:59 to 01:00, so the day began at 01:00. Where midnight happens twice,
it is the earlier one.

#### Comparing dates

`isBefore`, `isAfter`, `isBeforeOrEqual`, `isAfterOrEqual`, and [compareTo](#compareto) compare with another date.

```php
$date = LocalDate::of(year: 2026, month: 5, day: 23);
$date->isBefore(other: LocalDate::of(year: 2026, month: 6, day: 10)); # true
```

#### daysUntil

Counts the days to another date. The result is negative when the other date is earlier.

```php
$date = LocalDate::of(year: 2026, month: 5, day: 23);
$date->daysUntil(other: LocalDate::of(year: 2026, month: 6, day: 10)); # 18
$date->daysUntil(other: LocalDate::of(year: 2026, month: 5, day: 20)); # -3
```

### TimeOfDay

An hour and a minute, from 00:00 to 23:59, without date and without timezone, for opening hours and schedules. Both are
public properties, `hour` and `minute`.

#### from

Creates a time of day from the hour and the minute.

```php
TimeOfDay::from(hour: 8, minute: 30)->toString(); # 08:30
```

Raises `InvalidTimeOfDay` when the hour or the minute is out of range.

#### fromString

Reads `HH:MM` and `HH:MM:SS`, with or without a fraction, the format of many databases. **The seconds are discarded.**

```php
TimeOfDay::fromString(value: '18:45:10')->toString(); # 18:45
```

Raises `InvalidTimeOfDay` when the text has another format or is out of range. The hour needs two digits.
`tryFromString` returns `null` instead.

#### fromInstant

Returns the time of day of an instant in UTC. For another timezone, use [toTimeOfDay](#tolocaldate-and-totimeofday).

```php
TimeOfDay::fromInstant(instant: Instant::fromString(value: '2026-02-17T14:30:00Z'))->toString(); # 14:30
```

#### midnight and noon

Create `00:00` and `12:00`.

```php
TimeOfDay::midnight()->toString(); # 00:00
TimeOfDay::noon()->toString();     # 12:00
```

#### Comparing times

`isBefore`, `isAfter`, `isBeforeOrEqual`, `isAfterOrEqual`, and [compareTo](#compareto) compare with another time of
day.

```php
TimeOfDay::from(hour: 8, minute: 30)->isBefore(other: TimeOfDay::noon()); # true
```

#### durationUntil

Returns the [Duration](#duration) until a later time of the same day.

```php
$opensAt = TimeOfDay::from(hour: 8, minute: 30);
$opensAt->durationUntil(other: TimeOfDay::from(hour: 18, minute: 0))->toMinutes(); # 570
```

Raises `InvalidTimeOfDay` when the other time is not later. It does not cross midnight, so it does not measure from
22:00 to 06:00.

#### Converting times

| Method                     | For `08:30`                                                    |
|----------------------------|----------------------------------------------------------------|
| `toString()`               | `08:30`                                                        |
| `toDuration()`             | A [Duration](#duration) of 30600 seconds, counted from `00:00` |
| `toMinutesSinceMidnight()` | `510`                                                          |

### DayOfWeek

An enum that follows ISO 8601, from `Monday` with value 1 to `Sunday` with value 7. To get the day of a date, use
[dayOfWeek](#reading-the-parts).

#### fromInstant

Returns the day of the week of an instant in UTC. For another timezone, use
`$instant->toLocalDate(zone: $zone)->dayOfWeek()`.

```php
$day = DayOfWeek::fromInstant(instant: Instant::fromString(value: '2026-02-17T10:30:00Z'));
$day->name;  # Tuesday
$day->value; # 2
```

#### isWeekday and isWeekend

Tell whether the day is from Monday to Friday, or is Saturday or Sunday.

```php
DayOfWeek::Monday->isWeekday(); # true
DayOfWeek::Monday->isWeekend(); # false
```

#### distanceTo

Counts the days forward until another day of the week, from 0 to 6.

```php
DayOfWeek::Friday->distanceTo(other: DayOfWeek::Monday); # 3
DayOfWeek::Monday->distanceTo(other: DayOfWeek::Monday); # 0
```

### Timezone

A valid [IANA timezone](https://www.iana.org/time-zones) identifier. The public property `value` and the method
`toString` return it.

#### from

Creates a timezone from its identifier.

```php
Timezone::from(identifier: 'America/Sao_Paulo')->toString(); # America/Sao_Paulo
```

A former name, such as `Asia/Calcutta`, is accepted and kept. It is not equal to the current name, `Asia/Kolkata`.

Raises `InvalidTimezone` for an offset such as `+03:00`, an abbreviation such as `PDT`, and an identifier in another
case. `tryFrom` returns `null` instead.

#### utc

Creates the UTC timezone.

```php
Timezone::utc()->value; # UTC
```

#### local

Creates the timezone from the default one of PHP, set by `date.timezone` or `date_default_timezone_set`. Use it for text
that people read next to other local times, such as a log.

```php
Timezone::local()->value; # UTC, unless PHP has another default
```

#### toDateTimeZone

Converts to a native `DateTimeZone`.

```php
Timezone::from(identifier: 'Asia/Tokyo')->toDateTimeZone()->getName(); # Asia/Tokyo
Timezone::from(identifier: 'CET')->toDateTimeZone()->getName();        # Europe/Brussels
```

PHP reads `CET`, `EET`, `MET`, and `WET` without daylight saving time. For these four, the result has the name of an
equivalent location, which has the right offset all year.

### Timezones

An immutable collection of [Timezone](#timezone), for example the ones your application supports. The searches compare
the text of the identifier, so a former name does not find the current one.

#### from and fromStrings

Create the collection from `Timezone` objects or from identifiers.

```php
Timezones::from(Timezone::utc(), Timezone::from(identifier: 'Asia/Tokyo'))->count(); # 2
Timezones::fromStrings('UTC', 'Asia/Tokyo')->count();                                # 2
```

`fromStrings` raises `InvalidTimezone` when an identifier is not valid.

#### ofCountry

Creates the collection from the timezones that PHP lists for an ISO 3166-1 alpha-2 country code, in alphabetical order.
It is empty for an unknown country.

```php
Timezones::ofCountry(alpha2: 'PT')->toStrings(); # ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']
```

Raises `InvalidCountryCode` when the code does not have two letters.

#### contains

Tells whether an identifier is in the collection.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->contains(iana: 'Asia/Tokyo'); # true
```

#### findByIdentifier

Returns the `Timezone` with that identifier, or `null`.

```php
$supported = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');
$supported->findByIdentifier(iana: 'Asia/Tokyo')->value; # Asia/Tokyo
$supported->findByIdentifier(iana: 'Europe/Paris');      # null
```

#### findByIdentifierOrUtc

Returns UTC instead of `null` when there is none, even if UTC is not in the collection.

```php
$supported = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');
$supported->findByIdentifierOrUtc(iana: 'Europe/Paris')->value; # UTC
```

#### Reading the collection

| Method        | Returns                         |
|---------------|---------------------------------|
| `all()`       | The list of `Timezone` objects. |
| `count()`     | The number of timezones.        |
| `toStrings()` | The list of identifiers.        |

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->toStrings(); # ['UTC', 'Asia/Tokyo']
```

### Current moment

Receive a clock instead of calling `Instant::now()`, and a test can choose the moment.

#### WallClock

The contract, with one method, `now`, that returns an [Instant](#instant). `SystemWallClock` is the implementation for
production, and reads the clock of the operating system.

```php
new SystemWallClock()->now()->toIso8601(); # 2026-02-17T10:30:00+00:00, for example
```

`unixMicroseconds`, only in `SystemWallClock`, reads the same clock as an integer and creates no `Instant`. It is for
code that reads the time for every value it generates, such as an identifier ordered by time.

#### FixedWallClock

The implementation for tests. It always returns the moment given to `at`.

```php
$clock = FixedWallClock::at(moment: Instant::fromString(value: '2026-02-17T10:30:00Z'));
$clock->now()->toIso8601(); # 2026-02-17T10:30:00+00:00
```

#### Adapting a PSR-20 clock

One class cannot implement both contracts, because the `now` of PSR-20 returns a `DateTimeImmutable`. Wrap the clock in
an adapter. The `psr/clock` package is not installed with this library.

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
        return Instant::fromDateTime(dateTime: $this->clock->now());
    }
}
```

### Reading and writing text

#### DateTimeText

Reads a date and time that came from outside, such as a filter of a request, when [Instant](#instant) is too strict. The
time and the offset are optional, and the fraction has up to nine digits. `tryFrom` returns `null` for any other text.

```php
DateTimeText::tryFrom(value: '2026-02-17')->toDatabaseText();                   # 2026-02-17 00:00:00
DateTimeText::tryFrom(value: '2026-02-17T10:30:00.5-03:00')->toDatabaseText();  # 2026-02-17 13:30:00.5
DateTimeText::tryFrom(value: 'yesterday');                                      # null
```

`toDatabaseText` writes the moment in UTC and keeps the fraction digits as they came.

#### CalendarInterval

Writes a native `DateInterval` as an ISO 8601 duration.

```php
CalendarInterval::fromDateInterval(interval: new DateInterval('P1M2DT30S'))->toString(); # P1M2DT30S
```

An interval created from a text about weekdays, such as `next monday`, has no ISO 8601 form, so its own text is
returned.

### Measuring

Do not measure how long code takes with two calls to `Instant::now()`, because the system clock can be adjusted between
them. A stopwatch reads a clock that never moves backward.

#### Stopwatch

`start` begins the measurement, and `elapsed` returns the time since then as an [Elapsed](#elapsed). It does not stop
the stopwatch, so each call measures from the same start.

```php
$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());
usleep(1500);
$stopwatch->elapsed()->toMilliseconds(); # 1.56, for example
```

#### Elapsed

An interval in nanoseconds, in the public property `nanoseconds`. `toMilliseconds` rounds it to two decimal places.
Create one with `fromNanoseconds` when you already have the interval.

```php
Elapsed::fromNanoseconds(nanoseconds: 1562345)->toMilliseconds(); # 1.56
```

`fromDuration` and `toDuration` convert from and to a [Duration](#duration), and `toDuration` rounds up to the next
whole second. `toMicroseconds` drops the remaining nanoseconds.

#### MonotonicClock

The contract that the stopwatch reads, with one method, `nanoseconds`. `SystemMonotonicClock` is the implementation for
production.

```php
$clock = new SystemMonotonicClock();
$startedAt = $clock->nanoseconds();
$clock->nanoseconds() - $startedAt; # 1250, for example
```

A reading is not a date. Only the difference between two readings of the same clock has a meaning.

#### ScriptedMonotonicClock

The implementation for tests. It returns the readings given to `reading` in order, in nanoseconds, and then repeats the
last one. It needs at least one reading.

```php
$stopwatch = Stopwatch::start(clock: ScriptedMonotonicClock::reading(0, 1_500_000));
$stopwatch->elapsed()->toMilliseconds(); # 1.5
```

### Waiting

#### Sleeper

The contract of a pause, with one method, `sleep`, in microseconds. `SystemSleeper` is the implementation for
production, and blocks the process.

```php
SystemSleeper::create()->sleep(microseconds: 250_000);
```

In a coroutine runtime, or in a test, give `using` the functions that pause:

```php
$pauses = [];
$sleeper = SystemSleeper::using(
    pauseSeconds: function (int $seconds) use (&$pauses): void {
        $pauses[] = $seconds;
    },
    pauseMicroseconds: function (int $microseconds): void {
    }
);
$sleeper->sleep(microseconds: 2_000_000); # $pauses is [2], and nothing waited
```

#### Deadline

The moment that ends a wait, measured by a [MonotonicClock](#monotonicclock).

```php
$limit = Elapsed::fromDuration(duration: Duration::fromSeconds(seconds: 30));
$deadline = Deadline::after(clock: new SystemMonotonicClock(), limit: $limit);

$deadline->hasPassed();               # false
$deadline->remaining()->toDuration(); # 30 seconds, rounded up
```

`earliest` returns the one that ends first between two deadlines of the same clock.

### Equality

Values are compared by content, never by instance. `Instant`, `Duration`, `Period`, `LocalDate`, `TimeOfDay`,
`Timezone`, `Timezones`, and `Elapsed` have both methods. `DayOfWeek` is an enum, so compare it with `===`.

#### equals

Tells whether two values have the same type and the same content, however each one was created.

```php
$utc = Instant::fromString(value: '2026-02-17T08:27:21Z');
$utc->equals(other: Instant::fromString(value: '2026-02-17T05:27:21-03:00')); # true
$utc->equals(other: Instant::fromString(value: '2026-02-17T08:27:21.5Z'));    # false
```

The microseconds count, even when [toIso8601](#toiso8601) does not show them.

#### hashCode

Returns a text that is the same for equal values, so it can be the key of an array.

```php
$date = LocalDate::of(year: 2026, month: 2, day: 17);
$date->hashCode() === LocalDate::fromString(value: '2026-02-17')->hashCode(); # true
```

### Serializing

`json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library, write the
same form.

#### JSON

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

```php
json_encode(['day' => DayOfWeek::Tuesday, 'length' => Duration::fromMinutes(minutes: 30)]); # {"day":2,"length":1800}
```

Each class of the table also has `toJson`, which returns the same JSON as text. `DayOfWeek` is an enum and does not.

```php
TimeOfDay::from(hour: 10, minute: 30)->toJson(); # {"hour":10,"minute":30}
```

**An `Instant` loses its fraction of a second in this form.** To send it, encode the text of
[`toIso8601`](#toiso8601) with `Precision::Microseconds`.

#### Mapper

Builds your objects from arrays or JSON, and writes them back.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Duration;
use TinyBlocks\Time\LocalDate;

final readonly class Course
{
    public function __construct(public LocalDate $startsOn, public Duration $duration)
    {
    }
}

$mapper = Mapper::create();
$course = $mapper->toObject(type: Course::class, source: '{"startsOn":"2026-05-23","duration":5400}');

$course->duration->toMinutes();   # 90
$mapper->toJson(source: $course); # {"startsOn":"2026-05-23","duration":5400}
```

The values go through the same factories as in your code and raise the same exceptions, so an hour of 99 raises
`InvalidTimeOfDay`. A `Period` or a `TimeOfDay` with a missing part raises
`TinyBlocks\Mapper\Exceptions\UnmappableSource`.

#### Keeping microseconds

Write with `preservingMicroseconds()` to keep the fraction of a second of every `Instant`, also inside a `Period`. A
text without the fraction is still read.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;

final readonly class Event
{
    public function __construct(public string $name, public Instant $occurredAt)
    {
    }
}

$event = new Event(name: 'launch', occurredAt: Instant::fromString(value: '2026-02-17T10:30:00.123456Z'));

Mapper::create()->toJson(source: $event, configuration: Configuration::default()->preservingMicroseconds());
# {"name":"launch","occurredAt":"2026-02-17T10:30:00.123456+00:00"}
```

A `Period` that starts and ends within the same second needs this option. Without the fraction, its two bounds are
written as the same moment, and reading them raises `InvalidPeriod`.

## FAQ

### 01. Is adding one day the same as adding 24 hours?

Not when the clocks change. `Duration::fromDays(days: 1)` is always 24 hours. To keep the wall clock, shift the date and
return to an instant in the timezone.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Duration;
use TinyBlocks\Time\LocalDate;
use TinyBlocks\Time\TimeOfDay;
use TinyBlocks\Time\Timezone;

$newYork = Timezone::from(identifier: 'America/New_York');
$saturday = LocalDate::of(year: 2026, month: 3, day: 7);
$noon = $saturday->atTime(time: TimeOfDay::noon(), zone: $newYork);

$later = $noon->plus(duration: Duration::fromDays(days: 1));
$nextDay = $saturday->plusDays(days: 1)->atTime(time: TimeOfDay::noon(), zone: $newYork);

$later->toTimeOfDay(zone: $newYork)->toString();   # 13:00
$nextDay->toTimeOfDay(zone: $newYork)->toString(); # 12:00
```

### 02. Should I use Duration or Elapsed?

Use `Duration` for time that your domain talks about, such as a meeting of 90 minutes or a token that expires in one
hour. It counts seconds and works with `Instant` and `Period`. Use `Elapsed` for the result of a measurement, where a
second is too coarse.

## License

**Time** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
