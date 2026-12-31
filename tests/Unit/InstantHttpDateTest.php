<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\Instant;

final class InstantHttpDateTest extends TestCase
{
    public function testToHttpDateThenWritesTheImfFixdate(): void
    {
        /** @Given an instant with a fraction, on a day with one digit */
        $instant = Instant::fromString(value: '2026-02-07T10:30:05.999999Z');

        /** @When it is written as an HTTP date */
        $httpDate = $instant->toHttpDate();

        /** @Then the date is in GMT, without the fraction */
        self::assertSame('Sat, 07 Feb 2026 10:30:05 GMT', $httpDate);
    }

    #[DataProvider('unreadableDatesDataProvider')]
    public function testTryFromHttpDateWhenTextIsNotAnHttpDateThenReturnsNull(string $value): void
    {
        /** @Given the current moment */
        $now = Instant::fromString(value: '2026-12-09T12:00:00Z');

        /** @When the text is read */
        $instant = Instant::tryFromHttpDate(now: $now, value: $value);

        /** @Then there is no instant */
        self::assertNull($instant);
    }

    #[DataProvider('readableDatesDataProvider')]
    public function testTryFromHttpDateWhenFormIsOfRfc9110ThenCreatesTheInstant(string $value, string $expected): void
    {
        /** @Given the current moment */
        $now = Instant::fromString(value: '2026-12-09T12:00:00Z');

        /** @When the text is read */
        $instant = Instant::tryFromHttpDate(now: $now, value: $value);

        /** @Then the instant is the one the text names */
        self::assertSame($expected, $instant?->toIso8601());
    }

    public static function readableDatesDataProvider(): array
    {
        $months = [];

        foreach (explode(' ', 'Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec') as $index => $name) {
            $months[$name] = [
                'value'    => sprintf('Mon, 09 %s 2026 12:00:10 GMT', $name),
                'expected' => sprintf('2026-%02d-09T12:00:10+00:00', ($index + 1))
            ];
        }

        return [
            ...$months,
            'RFC 850'                 => [
                'value'    => 'Wednesday, 09-Dec-26 12:00:20 GMT',
                'expected' => '2026-12-09T12:00:20+00:00'
            ],
            'IMF of another century'  => [
                'value'    => 'Mon, 09 Dec 1901 12:00:00 GMT',
                'expected' => '1901-12-09T12:00:00+00:00'
            ],
            'RFC 850 fifty years on'  => [
                'value'    => 'Wednesday, 09-Dec-76 12:00:00 GMT',
                'expected' => '2076-12-09T12:00:00+00:00'
            ],
            'RFC 850 past century'    => [
                'value'    => 'Friday, 09-Dec-77 12:00:00 GMT',
                'expected' => '1977-12-09T12:00:00+00:00'
            ],
            'RFC 850 turn of century' => [
                'value'    => 'Saturday, 09-Dec-00 12:00:00 GMT',
                'expected' => '2000-12-09T12:00:00+00:00'
            ],
            'Asctime with padded day' => [
                'value'    => 'Wed Dec  9 12:00:03 2026',
                'expected' => '2026-12-09T12:00:03+00:00'
            ],
            'Asctime with two digits' => [
                'value'    => 'Thu Dec 10 12:00:03 2026',
                'expected' => '2026-12-10T12:00:03+00:00'
            ]
        ];
    }

    public static function unreadableDatesDataProvider(): array
    {
        return [
            'Not a date'                 => ['value' => 'soon'],
            'Unknown zone'               => ['value' => 'Wed, 09 Dec 2026 12:00:10 UTC'],
            'Unknown month'              => ['value' => 'Wed, 09 Sec 2026 12:00:10 GMT'],
            'Text after the asctime'     => ['value' => 'Wed Dec  9 12:00:03 2026 GMT'],
            'Text before the RFC 850'    => ['value' => 'x Wednesday, 09-Dec-26 12:00:20 GMT'],
            'Text after the RFC 850'     => ['value' => 'Wednesday, 09-Dec-26 12:00:20 GMT x'],
            'Text before the asctime'    => ['value' => 'x Wed Dec  9 12:00:03 2026'],
            'Text before the fixdate'    => ['value' => 'x Wed, 09 Dec 2026 12:00:10 GMT'],
            'Text after the fixdate'     => ['value' => 'Wed, 09 Dec 2026 12:00:10 GMT x'],
            'Day outside the calendar'   => ['value' => 'Mon, 31 Feb 2026 12:00:00 GMT']
        ];
    }
}
