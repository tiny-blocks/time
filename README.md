# Time

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/time/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Instant](#instant)
    + [Precision](#precision)
    + [Duration](#duration)
    + [Period](#period)
    + [LocalDate](#localdate)
    + [TimeOfDay](#timeofday)
    + [DayOfWeek](#dayofweek)
    + [Timezone](#timezone)
    + [Timezones](#timezones)
    + [WallClock](#wallclock)
    + [SystemWallClock](#systemwallclock)
    + [FixedWallClock](#fixedwallclock)
    + [DateTimeText](#datetimetext)
    + [CalendarInterval](#calendarinterval)
    + [Stopwatch](#stopwatch)
    + [Elapsed](#elapsed)
    + [MonotonicClock](#monotonicclock)
    + [SystemMonotonicClock](#systemmonotonicclock)
    + [ScriptedMonotonicClock](#scriptedmonotonicclock)
    + [Sleeper](#sleeper)
    + [SystemSleeper](#systemsleeper)
    + [Deadline](#deadline)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Time](https://tiny-blocks.github.io/time/) models time as immutable value objects for PHP. Each concept has its own
type: a moment, a quantity of time, an interval, a date, a time of day, a day of the week, and a timezone. Code states
which one it means, and invalid values are refused when they are created.

Moments are always kept in UTC with microsecond precision. A timezone is used only where a calendar date or a wall clock
is involved, and you name it.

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

| Type                    | Represents                                      | Example                     |
|-------------------------|-------------------------------------------------|-----------------------------|
| [Instant](#instant)     | A moment in UTC.                                | `2026-02-17T10:30:00+00:00` |
| [Duration](#duration)   | A quantity of time in whole seconds.            | 90 minutes                  |
| [Period](#period)       | The interval between two instants.              | From 10:00 to 11:00         |
| [LocalDate](#localdate) | A calendar date, without time or timezone.      | `2026-02-17`                |
| [TimeOfDay](#timeofday) | An hour and a minute, without date or timezone. | `08:30`                     |
| [DayOfWeek](#dayofweek) | A day of the week.                              | Tuesday                     |
| [Timezone](#timezone)   | An IANA timezone identifier.                    | `America/Sao_Paulo`         |
| [Elapsed](#elapsed)     | A measured interval in nanoseconds.             | 1.5 milliseconds            |

Values are compared by content, never by instance.

The short examples below use the classes of the same namespace, `TinyBlocks\Time`.

The exceptions are in `TinyBlocks\Time\Exceptions` and extend `InvalidArgumentException`.

### Instant

A single moment, always in UTC with microsecond precision. The latest one is `9999-12-31T23:59:59.999999+00:00`, and an
operation that would go past it raises `InvalidInstant`.

It also implements `ConfigurableScalar` of [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), which the mapper
calls to write it.

#### Instant::now

Returns the current moment. In code that you test, prefer a [WallClock](#wallclock).

```php
Instant::now()->toIso8601();
# For example, 2026-02-17T10:30:00+00:00
```

#### Instant::fromString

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

Raises `InvalidInstant` when the text cannot be read, or is not a real date and time.

#### Instant::tryFromString

Does the same as [Instant::fromString](#instantfromstring), and returns `null` when the text is refused.

```php
Instant::tryFromString(value: 'yesterday'); # null
```

#### Instant::fromUnixSeconds

Creates an instant from a Unix timestamp in seconds. A negative number is a moment before 1970.

```php
Instant::fromUnixSeconds(seconds: 0)->toIso8601(); # 1970-01-01T00:00:00+00:00
```

#### Instant::fromDateTime

Creates an instant from a native date-time, such as a `DateTimeImmutable`, in any timezone. The microseconds are kept.

```php
$dateTime = new DateTimeImmutable('2026-02-17 10:30:00.5', new DateTimeZone('America/Sao_Paulo'));
Instant::fromDateTime(dateTime: $dateTime)->toIso8601(); # 2026-02-17T13:30:00+00:00
```

#### Instant::tryFromHttpDate

Reads the date of an HTTP header, such as `Expires` and `Retry-After`. It reads the three forms of
[RFC 9110](https://www.rfc-editor.org/rfc/rfc9110#section-5.6.7) and returns `null` for any other text. The current
moment decides the century of a year written with two digits.

```php
$now = Instant::fromString(value: '2026-02-17T10:30:00Z');
$retryAt = Instant::tryFromHttpDate(now: $now, value: 'Tuesday, 17-Feb-26 10:30:05 GMT');
$retryAt->toIso8601(); # 2026-02-17T10:30:05+00:00
```

#### Instant::plus

Shifts the instant forward by an exact [Duration](#duration).

```php
$instant = Instant::fromString(value: '2026-02-17T10:00:00Z');
$instant->plus(duration: Duration::fromMinutes(minutes: 30))->toIso8601(); # 2026-02-17T10:30:00+00:00
```

#### Instant::minus

Shifts the instant backward by an exact [Duration](#duration).

```php
$instant = Instant::fromString(value: '2026-02-17T10:00:00Z');
$instant->minus(duration: Duration::fromHours(hours: 2))->toIso8601(); # 2026-02-17T08:00:00+00:00
```

Raises `InvalidInstant` when the result is before the lowest Unix timestamp that an integer holds.

#### Instant::plusMonths

Shifts the calendar date forward by a number of months and keeps the time of day. The day is reduced to the last day of
a shorter month. A negative number shifts backward.

```php
$instant = Instant::fromString(value: '2026-01-31T10:00:00Z');
$instant->plusMonths(months: 1)->toIso8601(); # 2026-02-28T10:00:00+00:00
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
| Does not exist, the clocks go forward | Moves forward by the same gap, as in [LocalDate::atTime](#localdateattime).      |
| Happens twice, the clocks go back     | Keeps the offset of the original instant, or is the earlier when neither has it. |

Raises `InvalidLocalDate` when the shifted date is outside the years 1 to 9999.

#### Instant::minusMonths

Shifts the calendar date backward by a number of months, by the rules of [Instant::plusMonths](#instantplusmonths).

```php
$instant = Instant::fromString(value: '2026-03-31T10:00:00Z');
$instant->minusMonths(months: 1)->toIso8601(); # 2026-02-28T10:00:00+00:00
```

#### Instant::plusYears

Shifts the calendar date forward by a number of years, by the rules of [Instant::plusMonths](#instantplusmonths).

```php
$instant = Instant::fromString(value: '2028-02-29T10:00:00Z');
$instant->plusYears(years: 1)->toIso8601(); # 2029-02-28T10:00:00+00:00
```

#### Instant::minusYears

Shifts the calendar date backward by a number of years, by the rules of [Instant::plusMonths](#instantplusmonths).

```php
$instant = Instant::fromString(value: '2026-01-31T10:00:00Z');
$instant->minusYears(years: 1)->toIso8601(); # 2025-01-31T10:00:00+00:00
```

#### Instant::isBefore

Tells whether this instant is before the other.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$start->isBefore(other: Instant::fromString(value: '2026-02-17T11:30:00Z')); # true
```

#### Instant::isAfter

Tells whether this instant is after the other.

```php
$deliveredAt = Instant::fromString(value: '2026-02-17T11:30:00Z');
$deliveredAt->isAfter(other: Instant::fromString(value: '2026-02-17T10:00:00Z')); # true
$deliveredAt->isAfter(other: $deliveredAt);                                       # false
```

#### Instant::isBeforeOrEqual

Tells whether this instant is before the other, or the same moment.

```php
$expiresAt = Instant::fromString(value: '2026-02-17T10:00:00Z');
$expiresAt->isBeforeOrEqual(other: Instant::fromString(value: '2026-02-17T07:00:00-03:00')); # true
```

#### Instant::isAfterOrEqual

Tells whether this instant is after the other, or the same moment.

```php
$opensAt = Instant::fromString(value: '2026-02-17T10:00:00Z');
$opensAt->isAfterOrEqual(other: $opensAt->plus(duration: Duration::fromSeconds(seconds: 1))); # false
```

#### Instant::compareTo

Returns a negative number, zero, or a positive number when this instant is before, the same moment as, or after the
other. Use it to sort.

```php
$instants = [Instant::fromUnixSeconds(seconds: 60), Instant::fromUnixSeconds(seconds: 0)];
usort($instants, static fn(Instant $left, Instant $right): int => $left->compareTo(other: $right));
$instants[0]->toUnixSeconds(); # 0
```

#### Instant::equals

Tells whether another value is the same moment, whatever offset it was written with.

```php
$utc = Instant::fromString(value: '2026-02-17T08:27:21Z');
$utc->equals(other: Instant::fromString(value: '2026-02-17T05:27:21-03:00')); # true
$utc->equals(other: Instant::fromString(value: '2026-02-17T08:27:21.5Z'));    # false
```

The microseconds count, even when [Instant::toIso8601](#instanttoiso8601) does not show them.

#### Instant::hashCode

Returns a text that is the same for equal values, so it can be the key of an array.

```php
$utc = Instant::fromString(value: '2026-02-17T08:27:21Z');
$utc->hashCode() === Instant::fromString(value: '2026-02-17T05:27:21-03:00')->hashCode(); # true
```

#### Instant::durationUntil

Returns the distance to another instant as a [Duration](#duration). It is never negative, whatever the order of the two,
so compare first when the order matters. An unfinished second is dropped.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$end = Instant::fromString(value: '2026-02-17T11:30:00.900000Z');
$end->durationUntil(other: $start)->toSeconds(); # 5400
```

Raises `InvalidSeconds` when the distance does not fit an integer.

#### Instant::toLocalDate

Returns the calendar date of a timezone at this instant, as a [LocalDate](#localdate).

```php
$instant = Instant::fromString(value: '2026-06-15T01:30:00Z');
$instant->toLocalDate(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601(); # 2026-06-14
```

Raises `InvalidLocalDate` when the date is outside the years 1 to 9999.

#### Instant::toTimeOfDay

Returns the wall clock of a timezone at this instant, as a [TimeOfDay](#timeofday). The seconds are discarded.

```php
$instant = Instant::fromString(value: '2026-06-15T01:30:00Z');
$instant->toTimeOfDay(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toString(); # 22:30
```

When the clocks go back, two instants one hour apart give the same time of day.

#### Instant::toIso8601

Writes the instant as text in UTC, in whole seconds by default. Pass a [Precision](#precision) to include the fraction.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toIso8601();                                   # 2026-02-17T10:30:00+00:00
$instant->toIso8601(precision: Precision::Microseconds); # 2026-02-17T10:30:00.272097+00:00
```

Pass a [Timezone](#timezone) to write the wall clock and the offset of a place instead of UTC.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00Z');
$instant->toIso8601(zone: Timezone::from(identifier: 'America/Sao_Paulo')); # 2026-02-17T07:30:00-03:00
```

#### Instant::toDatabaseText

Writes the instant for a database column, always in UTC. Read the column back with
[Instant::fromString](#instantfromstring).

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toDatabaseText(); # 2026-02-17 10:30:00.272097
```

**The column needs six fraction digits, such as `DATETIME(6)` in MySQL, or the microseconds are lost.** If the database
converts timestamps to the timezone of the session, set the session to UTC.

**For a column with a timezone, such as `TIMESTAMPTZ`, write [Instant::toIso8601](#instanttoiso8601) with
`Precision::Microseconds` instead, because this text has no offset.**

#### Instant::toHttpDate

Writes the date of an HTTP header, such as `Expires` and `Retry-After`.

```php
Instant::fromString(value: '2026-02-17T10:30:00Z')->toHttpDate(); # Tue, 17 Feb 2026 10:30:00 GMT
```

#### Instant::toUnixSeconds

Converts to a Unix timestamp, without the fraction.

```php
Instant::fromString(value: '2026-02-17T10:30:00.272097Z')->toUnixSeconds(); # 1771324200
```

#### Instant::toUnixMicroseconds

Converts to a Unix timestamp in microseconds.

```php
Instant::fromString(value: '2026-02-17T10:30:00.272097Z')->toUnixMicroseconds(); # 1771324200272097
```

#### Instant::toDateTimeImmutable

Converts to a native `DateTimeImmutable` in UTC that keeps the microseconds.

```php
$instant = Instant::fromString(value: '2026-02-17T10:30:00.272097Z');
$instant->toDateTimeImmutable()->format('d/m/Y H:i:s.u'); # 17/02/2026 10:30:00.272097
```

#### Instant::toJson

Returns the instant as JSON, the same form that `json_encode` writes.

```php
Instant::fromString(value: '2026-02-17T10:30:00Z')->toJson(); # "2026-02-17T10:30:00+00:00"
```

**An `Instant` loses its fraction of a second in this form.** To send it, encode the text of
[Instant::toIso8601](#instanttoiso8601) with `Precision::Microseconds`.

### Precision

An enum of the fraction digits that [Instant::toIso8601](#instanttoiso8601) writes. The digits left out are dropped, not
rounded.

| Case           | Fraction  | Use it for                                                 |
|----------------|-----------|------------------------------------------------------------|
| `Seconds`      | None.     | People, and services without fractions. It is the default. |
| `Milliseconds` | 3 digits. | Readers limited to milliseconds, such as JavaScript.       |
| `Microseconds` | 6 digits. | Text that must be read back as an equal instant.           |

### Duration

A quantity of time in whole seconds, never negative. It has no start and no end.

The methods that create a duration raise `InvalidSeconds` when the number is negative, or the total does not fit an
integer.

#### Duration::zero

Creates a duration of no time.

```php
Duration::zero()->toSeconds(); # 0
```

#### Duration::fromSeconds

Creates a duration from a number of seconds.

```php
Duration::fromSeconds(seconds: 90)->toMinutes(); # 1
```

#### Duration::fromMinutes

Creates a duration from a number of minutes.

```php
Duration::fromMinutes(minutes: 90)->toSeconds(); # 5400
```

#### Duration::fromHours

Creates a duration from a number of hours.

```php
Duration::fromHours(hours: 2)->toMinutes(); # 120
```

#### Duration::fromDays

Creates a duration from a number of days, always of 24 hours each.

```php
Duration::fromDays(days: 1)->toHours(); # 24
```

#### Duration::plus

Adds another duration.

```php
$meeting = Duration::fromMinutes(minutes: 90);
$meeting->plus(other: Duration::fromMinutes(minutes: 30))->toMinutes(); # 120
```

Raises `InvalidSeconds` when the sum does not fit an integer.

#### Duration::minus

Subtracts another duration.

```php
$meeting = Duration::fromMinutes(minutes: 90);
$meeting->minus(other: Duration::fromMinutes(minutes: 30))->toMinutes(); # 60
```

Raises `InvalidSeconds` when the other is longer.

#### Duration::divide

Returns how many whole times the other duration fits in this one.

```php
Duration::fromMinutes(minutes: 100)->divide(other: Duration::fromMinutes(minutes: 30)); # 3
```

Raises `InvalidSeconds` when the other is zero.

#### Duration::isZero

Tells whether there is no time.

```php
Duration::fromMinutes(minutes: 15)->isZero(); # false
```

#### Duration::isLessThan

Tells whether this duration is shorter than the other.

```php
Duration::fromMinutes(minutes: 15)->isLessThan(other: Duration::fromHours(hours: 2)); # true
```

#### Duration::isGreaterThan

Tells whether this duration is longer than the other.

```php
Duration::fromMinutes(minutes: 90)->isGreaterThan(other: Duration::fromHours(hours: 1)); # true
Duration::fromMinutes(minutes: 60)->isGreaterThan(other: Duration::fromHours(hours: 1)); # false
```

#### Duration::compareTo

Returns a negative number, zero, or a positive number when this duration is shorter than, equal to, or longer than the
other. Use it to sort.

```php
$breaks = [Duration::fromHours(hours: 1), Duration::fromMinutes(minutes: 15)];
usort($breaks, static fn(Duration $left, Duration $right): int => $left->compareTo(other: $right));
$breaks[0]->toMinutes(); # 15
```

#### Duration::equals

Tells whether another duration has the same number of seconds.

```php
Duration::fromMinutes(minutes: 60)->equals(other: Duration::fromHours(hours: 1)); # true
```

#### Duration::hashCode

Returns the same text for equal durations, as in [Instant::hashCode](#instanthashcode).

```php
Duration::fromMinutes(minutes: 60)->hashCode() === Duration::fromHours(hours: 1)->hashCode(); # true
```

#### Duration::toSeconds

Returns the duration in seconds.

```php
Duration::fromHours(hours: 2)->toSeconds(); # 7200
```

#### Duration::toMinutes

Returns the whole duration in minutes. An unfinished minute is dropped.

```php
Duration::fromSeconds(seconds: 179)->toMinutes(); # 2
```

#### Duration::toHours

Returns the whole duration in hours. An unfinished hour is dropped.

```php
Duration::fromMinutes(minutes: 90)->toHours(); # 1
```

#### Duration::toDays

Returns the whole duration in days. An unfinished day is dropped.

```php
Duration::fromMinutes(minutes: 90)->toDays(); # 0
```

#### Duration::toJson

Returns the number of seconds as JSON, the same form that `json_encode` writes.

```php
Duration::fromMinutes(minutes: 30)->toJson(); # 1800
```

### Period

The interval between two instants. The start is part of it, and the end is not. Both are public properties, `from` and
`to`.

#### Period::from

Creates a period from its two bounds.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::from(from: $start, to: Instant::fromString(value: '2026-02-17T11:00:00Z'));
$period->to->toIso8601(); # 2026-02-17T11:00:00+00:00
```

Raises `InvalidPeriod` when the start is not before the end.

#### Period::startingAt

Creates a period from its start and its length.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::startingAt(from: $start, duration: Duration::fromMinutes(minutes: 90));
$period->to->toIso8601(); # 2026-02-17T11:30:00+00:00
```

Raises `InvalidPeriod` when the duration is zero.

#### Period::contains

Tells whether an instant is in the period.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::startingAt(from: $start, duration: Duration::fromHours(hours: 1));
[$period->contains(instant: $period->from), $period->contains(instant: $period->to)]; # [true, false]
```

#### Period::overlapsWith

Tells whether two periods share any time. A period that starts exactly when the other ends does not overlap it.

```php
$first = Period::startingAt(from: Instant::fromUnixSeconds(seconds: 0), duration: Duration::fromHours(hours: 1));
$second = Period::startingAt(from: $first->to, duration: Duration::fromHours(hours: 1));
$first->overlapsWith(other: $second); # false
```

#### Period::duration

Returns the length of the period, by the rules of [Instant::durationUntil](#instantdurationuntil).

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::from(from: $start, to: Instant::fromString(value: '2026-02-17T11:00:00Z'));
$period->duration()->toMinutes(); # 60
```

#### Period::equals

Tells whether another period has the same start and the same end.

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$booking = Period::startingAt(from: $start, duration: Duration::fromMinutes(minutes: 60));
$booking->equals(other: Period::startingAt(from: $start, duration: Duration::fromHours(hours: 1))); # true
```

#### Period::hashCode

Returns the same text for equal periods, as in [Instant::hashCode](#instanthashcode).

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$booking = Period::startingAt(from: $start, duration: Duration::fromHours(hours: 1));
$booking->hashCode() === Period::from(from: $start, to: $booking->to)->hashCode(); # true
```

#### Period::toJson

Returns the two bounds as JSON, the same form that `json_encode` writes. Each bound is written by the rules of
[Instant::toJson](#instanttojson).

```php
$start = Instant::fromString(value: '2026-02-17T10:00:00Z');
$period = Period::startingAt(from: $start, duration: Duration::fromHours(hours: 1));
$period->toJson(); # {"from":"2026-02-17T10:00:00+00:00","to":"2026-02-17T11:00:00+00:00"}
```

### LocalDate

A calendar date without time and without timezone, for birthdays, due dates, and holidays. It goes from year 1 to 9999,
and a date that is outside this range or does not exist, such as February 30, raises `InvalidLocalDate`.

In the methods that shift the date, a negative number goes in the opposite direction.

#### LocalDate::of

Creates a date from the year, the month, and the day.

```php
LocalDate::of(year: 2026, month: 5, day: 23)->toIso8601(); # 2026-05-23
```

#### LocalDate::fromString

Reads a date in the format `YYYY-MM-DD`.

```php
LocalDate::fromString(value: '2026-05-23')->dayOfMonth(); # 23
```

Raises `InvalidLocalDate` for any other format.

#### LocalDate::tryFromString

Does the same as [LocalDate::fromString](#localdatefromstring), and returns `null` when the text is refused.

```php
LocalDate::tryFromString(value: '2026-02-30'); # null
```

#### LocalDate::today

Returns the current date in a timezone. Two timezones can have different dates at the same moment.

```php
LocalDate::today(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601();
# For example, 2026-05-23
```

#### LocalDate::plusDays

Shifts the date forward by a number of days.

```php
LocalDate::of(year: 2026, month: 5, day: 23)->plusDays(days: 10)->toIso8601(); # 2026-06-02
```

#### LocalDate::minusDays

Shifts the date backward by a number of days.

```php
LocalDate::of(year: 2026, month: 5, day: 23)->minusDays(days: 30)->toIso8601(); # 2026-04-23
```

#### LocalDate::plusMonths

Shifts the date forward by a number of months. It keeps the day, or reduces it to the last day of a shorter month.

```php
$date = LocalDate::of(year: 2026, month: 1, day: 31);
$date->plusMonths(months: 1)->toIso8601();                         # 2026-02-28
$date->plusMonths(months: 1)->minusMonths(months: 1)->toIso8601(); # 2026-01-28
```

As the second line shows, going back may not return the original date. For monthly due dates, always count from the
first date, not from the previous result.

#### LocalDate::minusMonths

Shifts the date backward by a number of months, by the rules of [LocalDate::plusMonths](#localdateplusmonths).

```php
LocalDate::of(year: 2026, month: 3, day: 31)->minusMonths(months: 1)->toIso8601(); # 2026-02-28
```

#### LocalDate::plusYears

Shifts the date forward by a number of years, by the rules of [LocalDate::plusMonths](#localdateplusmonths).

```php
LocalDate::of(year: 2028, month: 2, day: 29)->plusYears(years: 1)->toIso8601(); # 2029-02-28
```

#### LocalDate::minusYears

Shifts the date backward by a number of years, by the rules of [LocalDate::plusMonths](#localdateplusmonths).

```php
LocalDate::of(year: 2026, month: 5, day: 23)->minusYears(years: 1)->toIso8601(); # 2025-05-23
```

#### LocalDate::atTime

Turns the date and a [TimeOfDay](#timeofday) into an [Instant](#instant), in a timezone. It is the inverse of
[Instant::toLocalDate](#instanttolocaldate).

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

#### LocalDate::startOfDay

Returns the midnight of the date in a timezone, the same as [LocalDate::atTime](#localdateattime) with
`TimeOfDay::midnight()`.

```php
$date = LocalDate::of(year: 2018, month: 11, day: 4);
$date->startOfDay(zone: Timezone::from(identifier: 'America/New_York'))->toIso8601();  # 2018-11-04T04:00:00+00:00
$date->startOfDay(zone: Timezone::from(identifier: 'America/Sao_Paulo'))->toIso8601(); # 2018-11-04T03:00:00+00:00
```

On that date the clocks of São Paulo went from 23:59 to 01:00, so the day began at 01:00. Where midnight happens twice,
it is the earlier one.

#### LocalDate::year

Returns the year.

```php
LocalDate::fromString(value: '2026-02-17')->year(); # 2026
```

#### LocalDate::month

Returns the month, from 1 to 12.

```php
LocalDate::fromString(value: '2026-02-17')->month(); # 2
```

#### LocalDate::dayOfMonth

Returns the day of the month, from 1 to 31.

```php
LocalDate::fromString(value: '2026-02-28')->plusDays(days: 1)->dayOfMonth(); # 1
```

#### LocalDate::dayOfWeek

Returns the day of the week, as a [DayOfWeek](#dayofweek).

```php
LocalDate::of(year: 2026, month: 5, day: 23)->dayOfWeek(); # DayOfWeek::Saturday
```

#### LocalDate::isBefore

Tells whether this date is before the other.

```php
$date = LocalDate::of(year: 2026, month: 5, day: 23);
$date->isBefore(other: LocalDate::of(year: 2026, month: 6, day: 10)); # true
```

#### LocalDate::isAfter

Tells whether this date is after the other.

```php
$dueDate = LocalDate::fromString(value: '2026-02-17');
LocalDate::fromString(value: '2026-02-18')->isAfter(other: $dueDate); # true
```

#### LocalDate::isBeforeOrEqual

Tells whether this date is before the other, or the same.

```php
$dueDate = LocalDate::fromString(value: '2026-02-17');
$dueDate->isBeforeOrEqual(other: $dueDate); # true
```

#### LocalDate::isAfterOrEqual

Tells whether this date is after the other, or the same.

```php
$checkIn = LocalDate::fromString(value: '2026-02-17');
$checkIn->minusDays(days: 1)->isAfterOrEqual(other: $checkIn); # false
```

#### LocalDate::compareTo

Returns a negative number, zero, or a positive number when this date is before, the same as, or after the other. Use it
to sort.

```php
$holidays = [LocalDate::of(year: 2026, month: 12, day: 25), LocalDate::of(year: 2026, month: 1, day: 1)];
usort($holidays, static fn(LocalDate $left, LocalDate $right): int => $left->compareTo(other: $right));
$holidays[0]->toIso8601(); # 2026-01-01
```

#### LocalDate::equals

Tells whether another value is the same date.

```php
$date = LocalDate::of(year: 2026, month: 2, day: 17);
$date->equals(other: LocalDate::fromString(value: '2026-02-17')); # true
```

#### LocalDate::hashCode

Returns the same text for equal dates, as in [Instant::hashCode](#instanthashcode).

```php
$holidays = [LocalDate::fromString(value: '2026-12-25')->hashCode() => 'Christmas'];
$holidays[LocalDate::of(year: 2026, month: 12, day: 25)->hashCode()]; # Christmas
```

#### LocalDate::daysUntil

Counts the days to another date. The result is negative when the other date is earlier.

```php
$date = LocalDate::of(year: 2026, month: 5, day: 23);
$date->daysUntil(other: LocalDate::of(year: 2026, month: 6, day: 10)); # 18
$date->daysUntil(other: LocalDate::of(year: 2026, month: 5, day: 20)); # -3
```

#### LocalDate::toIso8601

Writes the date in the format `YYYY-MM-DD`.

```php
LocalDate::of(year: 2026, month: 2, day: 7)->toIso8601(); # 2026-02-07
```

#### LocalDate::toJson

Returns the date as JSON, the same form that `json_encode` writes.

```php
LocalDate::of(year: 2026, month: 2, day: 17)->toJson(); # "2026-02-17"
```

### TimeOfDay

An hour and a minute, from 00:00 to 23:59, without date and without timezone, for opening hours and schedules. Both are
public properties, `hour` and `minute`.

#### TimeOfDay::from

Creates a time of day from the hour and the minute.

```php
TimeOfDay::from(hour: 8, minute: 30)->toString(); # 08:30
```

Raises `InvalidTimeOfDay` when the hour or the minute is out of range.

#### TimeOfDay::fromString

Reads `HH:MM` and `HH:MM:SS`, with or without a fraction, the format of many databases. **The seconds are discarded.**

```php
TimeOfDay::fromString(value: '18:45:10')->toString(); # 18:45
```

Raises `InvalidTimeOfDay` when the text has another format or is out of range. The hour needs two digits.

#### TimeOfDay::tryFromString

Does the same as [TimeOfDay::fromString](#timeofdayfromstring), and returns `null` when the text is refused.

```php
TimeOfDay::tryFromString(value: '8:30'); # null
```

#### TimeOfDay::fromInstant

Returns the time of day of an instant in UTC. For another timezone, use [Instant::toTimeOfDay](#instanttotimeofday).

```php
TimeOfDay::fromInstant(instant: Instant::fromString(value: '2026-02-17T14:30:00Z'))->toString(); # 14:30
```

#### TimeOfDay::midnight

Creates `00:00`.

```php
TimeOfDay::midnight()->toString(); # 00:00
```

#### TimeOfDay::noon

Creates `12:00`.

```php
TimeOfDay::noon()->toString(); # 12:00
```

#### TimeOfDay::isBefore

Tells whether this time is before the other.

```php
TimeOfDay::from(hour: 8, minute: 30)->isBefore(other: TimeOfDay::noon()); # true
```

#### TimeOfDay::isAfter

Tells whether this time is after the other.

```php
$closesAt = TimeOfDay::fromString(value: '18:00');
TimeOfDay::fromString(value: '18:01')->isAfter(other: $closesAt); # true
```

#### TimeOfDay::isBeforeOrEqual

Tells whether this time is before the other, or the same.

```php
$closesAt = TimeOfDay::fromString(value: '18:00');
$closesAt->isBeforeOrEqual(other: TimeOfDay::from(hour: 18, minute: 0)); # true
```

#### TimeOfDay::isAfterOrEqual

Tells whether this time is after the other, or the same.

```php
$opensAt = TimeOfDay::fromString(value: '09:00');
TimeOfDay::fromString(value: '08:59')->isAfterOrEqual(other: $opensAt); # false
```

#### TimeOfDay::compareTo

Returns a negative number, zero, or a positive number when this time is before, the same as, or after the other. Use it
to sort.

```php
$departures = [TimeOfDay::fromString(value: '14:45'), TimeOfDay::fromString(value: '06:30')];
usort($departures, static fn(TimeOfDay $left, TimeOfDay $right): int => $left->compareTo(other: $right));
$departures[0]->toString(); # 06:30
```

#### TimeOfDay::equals

Tells whether another value is the same time of day.

```php
TimeOfDay::noon()->equals(other: TimeOfDay::fromString(value: '12:00')); # true
```

#### TimeOfDay::hashCode

Returns the same text for equal times, as in [Instant::hashCode](#instanthashcode).

```php
TimeOfDay::midnight()->hashCode() === TimeOfDay::from(hour: 0, minute: 0)->hashCode(); # true
```

#### TimeOfDay::durationUntil

Returns the [Duration](#duration) until a later time of the same day.

```php
$opensAt = TimeOfDay::from(hour: 8, minute: 30);
$opensAt->durationUntil(other: TimeOfDay::from(hour: 18, minute: 0))->toMinutes(); # 570
```

Raises `InvalidTimeOfDay` when the other time is not later. It does not cross midnight, so it does not measure from
22:00 to 06:00.

#### TimeOfDay::toString

Writes the time in the format `HH:MM`.

```php
TimeOfDay::from(hour: 9, minute: 5)->toString(); # 09:05
```

#### TimeOfDay::toDuration

Returns the time as a [Duration](#duration) counted from `00:00`.

```php
TimeOfDay::from(hour: 8, minute: 30)->toDuration()->toSeconds(); # 30600
```

#### TimeOfDay::toMinutesSinceMidnight

Returns the number of minutes counted from `00:00`.

```php
TimeOfDay::from(hour: 8, minute: 30)->toMinutesSinceMidnight(); # 510
```

#### TimeOfDay::toJson

Returns the hour and the minute as JSON, the same form that `json_encode` writes.

```php
TimeOfDay::from(hour: 10, minute: 30)->toJson(); # {"hour":10,"minute":30}
```

### DayOfWeek

An enum that follows ISO 8601, from `Monday` with value 1 to `Sunday` with value 7. To get the day of a date, use
[LocalDate::dayOfWeek](#localdatedayofweek).

It is an enum, so compare it with `===`. In JSON it is its value:

```php
json_encode(['day' => DayOfWeek::Tuesday, 'length' => Duration::fromMinutes(minutes: 30)]); # {"day":2,"length":1800}
```

#### DayOfWeek::fromInstant

Returns the day of the week of an instant in UTC. For another timezone, use
`$instant->toLocalDate(zone: $zone)->dayOfWeek()`.

```php
$day = DayOfWeek::fromInstant(instant: Instant::fromString(value: '2026-02-17T10:30:00Z'));
$day->name;  # Tuesday
$day->value; # 2
```

#### DayOfWeek::isWeekday

Tells whether the day is from Monday to Friday.

```php
DayOfWeek::Monday->isWeekday(); # true
```

#### DayOfWeek::isWeekend

Tells whether the day is Saturday or Sunday.

```php
DayOfWeek::Monday->isWeekend(); # false
```

#### DayOfWeek::distanceTo

Counts the days forward until another day of the week, from 0 to 6.

```php
DayOfWeek::Friday->distanceTo(other: DayOfWeek::Monday); # 3
DayOfWeek::Monday->distanceTo(other: DayOfWeek::Monday); # 0
```

### Timezone

A valid [IANA timezone](https://www.iana.org/time-zones) identifier, in the public property `value`.

#### Timezone::from

Creates a timezone from its identifier.

```php
Timezone::from(identifier: 'America/Sao_Paulo')->toString(); # America/Sao_Paulo
```

A former name, such as `Asia/Calcutta`, is accepted and kept. It is not equal to the current name, `Asia/Kolkata`.

Raises `InvalidTimezone` for an offset such as `+03:00`, an abbreviation such as `PDT`, and an identifier in another
case.

#### Timezone::tryFrom

Does the same as [Timezone::from](#timezonefrom), and returns `null` when the identifier is refused.

```php
Timezone::tryFrom(identifier: '+03:00'); # null
```

#### Timezone::utc

Creates the UTC timezone.

```php
Timezone::utc()->value; # UTC
```

#### Timezone::local

Creates the timezone from the default one of PHP, set by `date.timezone` or `date_default_timezone_set`. Use it for text
that people read next to other local times, such as a log.

```php
date_default_timezone_set('America/Bogota');
Timezone::local()->value; # America/Bogota
```

#### Timezone::equals

Tells whether another timezone has the same identifier.

```php
Timezone::from(identifier: 'Asia/Calcutta')->equals(other: Timezone::from(identifier: 'Asia/Kolkata')); # false
```

#### Timezone::hashCode

Returns the same text for equal timezones, as in [Instant::hashCode](#instanthashcode).

```php
Timezone::utc()->hashCode() === Timezone::from(identifier: 'UTC')->hashCode(); # true
```

#### Timezone::toString

Returns the identifier.

```php
Timezone::from(identifier: 'America/Sao_Paulo')->toString(); # America/Sao_Paulo
```

#### Timezone::toDateTimeZone

Converts to a native `DateTimeZone`.

```php
Timezone::from(identifier: 'Asia/Tokyo')->toDateTimeZone()->getName(); # Asia/Tokyo
Timezone::from(identifier: 'CET')->toDateTimeZone()->getName();        # Europe/Brussels
```

PHP reads `CET`, `EET`, `MET`, and `WET` without daylight saving time. For these four, the result has the name of an
equivalent location, which has the right offset all year.

#### Timezone::toJson

Returns the identifier as JSON, the same form that `json_encode` writes.

```php
Timezone::from(identifier: 'America/Sao_Paulo')->toJson(); # "America\/Sao_Paulo"
```

### Timezones

An immutable collection of [Timezone](#timezone), for example the ones your application supports. The searches compare
the text of the identifier, so a former name does not find the current one.

#### Timezones::from

Creates the collection from [Timezone](#timezone) objects.

```php
Timezones::from(Timezone::utc(), Timezone::from(identifier: 'Asia/Tokyo'))->count(); # 2
```

#### Timezones::fromStrings

Creates the collection from identifiers.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->count(); # 2
```

Raises `InvalidTimezone` when an identifier is not valid.

#### Timezones::ofCountry

Creates the collection from the timezones that PHP lists for an ISO 3166-1 alpha-2 country code, in alphabetical order.
It is empty for an unknown country.

```php
Timezones::ofCountry(alpha2: 'PT')->toStrings(); # ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']
```

Raises `InvalidCountryCode` when the code does not have two letters.

#### Timezones::contains

Tells whether an identifier is in the collection.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->contains(iana: 'Asia/Tokyo'); # true
```

#### Timezones::findByIdentifier

Returns the [Timezone](#timezone) with that identifier, or `null`.

```php
$supported = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');
$supported->findByIdentifier(iana: 'Asia/Tokyo')->value; # Asia/Tokyo
$supported->findByIdentifier(iana: 'Europe/Paris');      # null
```

#### Timezones::findByIdentifierOrUtc

Returns the [Timezone](#timezone) with that identifier, or UTC when there is none, even if UTC is not in the collection.

```php
$supported = Timezones::fromStrings('America/Sao_Paulo', 'Asia/Tokyo');
$supported->findByIdentifierOrUtc(iana: 'Europe/Paris')->value; # UTC
```

#### Timezones::all

Returns the [Timezone](#timezone) objects as an array.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->all()[1]->value; # Asia/Tokyo
```

#### Timezones::count

Returns the number of timezones.

```php
Timezones::ofCountry(alpha2: 'PT')->count(); # 3
```

#### Timezones::equals

Tells whether another collection has the same timezones in the same order.

```php
$supported = Timezones::fromStrings('UTC', 'Asia/Tokyo');
$supported->equals(other: Timezones::fromStrings('UTC', 'Asia/Tokyo')); # true
$supported->equals(other: Timezones::fromStrings('Asia/Tokyo', 'UTC')); # false
```

#### Timezones::hashCode

Returns the same text for equal collections, as in [Instant::hashCode](#instanthashcode).

```php
$supported = Timezones::from(Timezone::utc(), Timezone::from(identifier: 'Asia/Tokyo'));
$supported->hashCode() === Timezones::fromStrings('UTC', 'Asia/Tokyo')->hashCode(); # true
```

#### Timezones::toStrings

Returns the identifiers as an array of texts.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->toStrings(); # ['UTC', 'Asia/Tokyo']
```

#### Timezones::toJson

Returns the identifiers as JSON, the same form that `json_encode` writes.

```php
Timezones::fromStrings('UTC', 'Asia/Tokyo')->toJson(); # {"timezones":["UTC","Asia\/Tokyo"]}
```

### WallClock

The interface of a clock that gives the current moment. Receive it instead of calling [Instant::now](#instantnow), and a
test can choose the moment. Use [SystemWallClock](#systemwallclock) in production and [FixedWallClock](#fixedwallclock)
in tests.

A PSR-20 clock needs an adapter. One class cannot implement both interfaces, because the `now` of PSR-20 returns a
`DateTimeImmutable`. The `psr/clock` package is not installed with this library.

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

#### WallClock::now

Returns the current moment, as an [Instant](#instant).

```php
$clock = FixedWallClock::at(moment: Instant::fromString(value: '2026-02-17T23:30:00Z'));
$clock->now()->toLocalDate(zone: Timezone::utc())->toIso8601(); # 2026-02-17
```

### SystemWallClock

The [WallClock](#wallclock) for production, which reads the clock of the operating system.

```php
new SystemWallClock()->now()->toIso8601();
# For example, 2026-02-17T10:30:00+00:00
```

#### SystemWallClock::unixMicroseconds

Reads the same clock as an integer, in microseconds since 1970, and creates no [Instant](#instant). It is for code that
reads the time for every value it generates, such as an identifier ordered by time.

```php
new SystemWallClock()->unixMicroseconds();
# For example, 1798739295083283
```

### FixedWallClock

The [WallClock](#wallclock) for tests, which always returns the same moment.

#### FixedWallClock::at

Creates the clock from the moment that it returns.

```php
$clock = FixedWallClock::at(moment: Instant::fromString(value: '2026-02-17T10:30:00Z'));
$clock->now()->toIso8601(); # 2026-02-17T10:30:00+00:00
```

### DateTimeText

A date and time that came from outside as text, such as a filter of a request, for when [Instant](#instant) is too
strict.

#### DateTimeText::tryFrom

Reads the text. The time and the offset are optional, and the fraction has up to nine digits. It returns `null` for any
other text.

```php
DateTimeText::tryFrom(value: '2026-02-17')->toDatabaseText(); # 2026-02-17 00:00:00
DateTimeText::tryFrom(value: 'yesterday');                    # null
```

#### DateTimeText::toDatabaseText

Writes the moment in UTC and keeps the fraction digits as they came.

```php
DateTimeText::tryFrom(value: '2026-02-17T10:30:00.5-03:00')->toDatabaseText(); # 2026-02-17 13:30:00.5
```

### CalendarInterval

A native `DateInterval` that can be written as an ISO 8601 duration.

#### CalendarInterval::fromDateInterval

Creates it from the native interval.

```php
$interval = new DateTimeImmutable('2026-01-01')->diff(new DateTimeImmutable('2026-03-01'));
CalendarInterval::fromDateInterval(interval: $interval)->toString(); # P59D
```

#### CalendarInterval::toString

Writes the ISO 8601 duration.

```php
CalendarInterval::fromDateInterval(interval: new DateInterval('P1M2DT30S'))->toString(); # P1M2DT30S
```

An interval that is the difference between two dates and spans months is written in days. One created from a text about
weekdays, such as `next monday`, has no ISO 8601 form, so its own text is returned.

### Stopwatch

Measures how long code takes. Do not measure it with two calls to [Instant::now](#instantnow), because the system clock
can be adjusted between them. A stopwatch reads a [MonotonicClock](#monotonicclock), which never moves backward.

#### Stopwatch::start

Begins the measurement.

```php
$stopwatch = Stopwatch::start(clock: new SystemMonotonicClock());
usleep(1500);
$stopwatch->elapsed()->toMilliseconds();
# For example, 1.56
```

#### Stopwatch::elapsed

Returns the time since the start, as an [Elapsed](#elapsed). It does not stop the stopwatch, so each call measures from
the same start.

```php
$stopwatch = Stopwatch::start(clock: ScriptedMonotonicClock::reading(0, 1_500_000, 4_000_000));
$stopwatch->elapsed()->toMilliseconds(); # 1.5
$stopwatch->elapsed()->toMilliseconds(); # 4
```

### Elapsed

A measured interval in nanoseconds, in the public property `nanoseconds`. [Stopwatch::elapsed](#stopwatchelapsed)
returns one.

#### Elapsed::fromNanoseconds

Creates it from a number of nanoseconds, for when you already have the interval.

```php
Elapsed::fromNanoseconds(nanoseconds: 1562345)->toMilliseconds(); # 1.56
```

#### Elapsed::fromDuration

Creates it from a [Duration](#duration). One longer than about 292 years is reduced to that length.

```php
Elapsed::fromDuration(duration: Duration::fromSeconds(seconds: 2))->nanoseconds; # 2000000000
```

#### Elapsed::equals

Tells whether another interval has the same number of nanoseconds.

```php
$elapsed = Elapsed::fromDuration(duration: Duration::fromSeconds(seconds: 2));
$elapsed->equals(other: Elapsed::fromNanoseconds(nanoseconds: 2_000_000_000)); # true
```

#### Elapsed::hashCode

Returns the same text for equal intervals, as in [Instant::hashCode](#instanthashcode).

```php
$elapsed = Elapsed::fromNanoseconds(nanoseconds: 1_500_000);
$elapsed->hashCode() === Elapsed::fromNanoseconds(nanoseconds: 1_500_001)->hashCode(); # false
```

#### Elapsed::toMilliseconds

Returns the milliseconds as a `float`, rounded to two decimal places.

```php
Elapsed::fromNanoseconds(nanoseconds: 1_567_890)->toMilliseconds(); # 1.57
```

#### Elapsed::toMicroseconds

Returns the whole microseconds. The remaining nanoseconds are dropped.

```php
Elapsed::fromNanoseconds(nanoseconds: 1562345)->toMicroseconds(); # 1562
```

#### Elapsed::toDuration

Converts to a [Duration](#duration), rounded up to the next whole second.

```php
Elapsed::fromNanoseconds(nanoseconds: 1562345)->toDuration()->toSeconds(); # 1
```

Raises `InvalidSeconds` when the interval is of minus one second or less.

#### Elapsed::toJson

Returns the number of nanoseconds as JSON, the same form that `json_encode` writes.

```php
Elapsed::fromNanoseconds(nanoseconds: 1500000)->toJson(); # 1500000
```

### MonotonicClock

The interface of a clock that measures time. Use [SystemMonotonicClock](#systemmonotonicclock) in production and
[ScriptedMonotonicClock](#scriptedmonotonicclock) in tests.

#### MonotonicClock::nanoseconds

Returns the reading of the clock.

```php
$clock = new SystemMonotonicClock();
$startedAt = $clock->nanoseconds();
$clock->nanoseconds() - $startedAt;
# For example, 1250
```

A reading is not a date. Only the difference between two readings of the same clock has a meaning.

### SystemMonotonicClock

The [MonotonicClock](#monotonicclock) for production. Its constructor has no arguments.

### ScriptedMonotonicClock

The [MonotonicClock](#monotonicclock) for tests, which returns the readings that you choose.

#### ScriptedMonotonicClock::reading

Creates the clock from its readings, in nanoseconds. It returns them in order, and then repeats the last one. It needs
at least one reading.

```php
$stopwatch = Stopwatch::start(clock: ScriptedMonotonicClock::reading(0, 1_500_000));
$stopwatch->elapsed()->toMilliseconds(); # 1.5
```

### Sleeper

The interface of a pause. Use [SystemSleeper](#systemsleeper) in production.

#### Sleeper::sleep

Pauses for a number of microseconds.

```php
SystemSleeper::create()->sleep(microseconds: 250_000);
```

### SystemSleeper

The [Sleeper](#sleeper) for production.

#### SystemSleeper::create

Creates a sleeper that blocks the process.

```php
$sleeper = SystemSleeper::create();
$sleeper->sleep(microseconds: 1_500_000);
```

#### SystemSleeper::using

Creates a sleeper from the functions that pause, for a coroutine runtime or a test. The first one receives the whole
seconds, and the second one the microseconds that are left.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\SystemSleeper;

$pauses = [];
$sleeper = SystemSleeper::using(
    pauseSeconds: function (int $seconds) use (&$pauses): void {
        $pauses[] = $seconds;
    },
    pauseMicroseconds: function (int $microseconds): void {
    }
);

$sleeper->sleep(microseconds: 2_000_000);

$pauses; # [2]
```

Nothing waited in this example.

### Deadline

The moment that ends a wait, measured by a [MonotonicClock](#monotonicclock).

#### Deadline::after

Creates the deadline from the current reading of the clock and the time allowed.

```php
$limit = Elapsed::fromDuration(duration: Duration::fromSeconds(seconds: 30));
$deadline = Deadline::after(clock: new SystemMonotonicClock(), limit: $limit);
$deadline->hasPassed(); # false
```

#### Deadline::earliest

Returns the one that ends first between two deadlines of the same clock.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Time\Deadline;
use TinyBlocks\Time\Elapsed;
use TinyBlocks\Time\SystemMonotonicClock;

$clock = new SystemMonotonicClock();
$request = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 5_000_000_000));
$query = Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 1_000_000_000));

$request->earliest(other: $query) === $query; # true
```

#### Deadline::hasPassed

Tells whether the time allowed is over.

```php
$clock = ScriptedMonotonicClock::reading(0, 1_000);
Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 1_000))->hasPassed(); # true
```

#### Deadline::remaining

Returns the time left, as an [Elapsed](#elapsed). It is zero after the deadline.

```php
$clock = ScriptedMonotonicClock::reading(0, 400);
Deadline::after(clock: $clock, limit: Elapsed::fromNanoseconds(nanoseconds: 1_000))->remaining()->nanoseconds; # 600
```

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

### 03. How are the values read from JSON into my objects?

With [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library. It builds your objects
from arrays or JSON, and writes them back in the same form as `json_encode`.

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

### 04. How are the microseconds kept in JSON?

Write with `preservingMicroseconds()` of the mapper to keep the fraction of a second of every `Instant`, also inside a
`Period`. A text without the fraction is still read.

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
$json = Mapper::create()->toJson(source: $event, configuration: Configuration::default()->preservingMicroseconds());

$json; # {"name":"launch","occurredAt":"2026-02-17T10:30:00.123456+00:00"}
```

A `Period` that starts and ends within the same second needs this option. Without the fraction, its two bounds are
written as the same moment, and reading them raises `InvalidPeriod`.

## License

**Time** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
