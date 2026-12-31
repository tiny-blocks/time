<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\DateTimeText;

final class DateTimeTextTest extends TestCase
{
    #[DataProvider('validTextsDataProvider')]
    public function testTryFromWhenTextIsADateTimeThenCreatesIt(string $value): void
    {
        /** @Given a text that names a date and possibly a time */

        /** @When it is read */
        $text = DateTimeText::tryFrom(value: $value);

        /** @Then it is accepted */
        self::assertNotNull($text);
    }

    #[DataProvider('invalidTextsDataProvider')]
    public function testTryFromWhenTextIsNotADateTimeThenReturnsNull(string $value): void
    {
        /** @Given a text that names no date of the calendar in the supported years */

        /** @When it is read */
        $text = DateTimeText::tryFrom(value: $value);

        /** @Then it is refused */
        self::assertNull($text);
    }

    #[DataProvider('writtenTextsDataProvider')]
    public function testToDatabaseTextThenWritesUtcWithTheFractionAsItCame(string $value, string $expected): void
    {
        /** @Given a date and time received as text */
        $text = DateTimeText::tryFrom(value: $value);

        /** @When it is written for a database */
        $databaseText = $text?->toDatabaseText();

        /** @Then it is in UTC, without an offset */
        self::assertSame($expected, $databaseText);
    }

    public static function validTextsDataProvider(): array
    {
        return [
            'Date only'                   => ['value' => '2023-01-15'],
            'Leap day'                    => ['value' => '2024-02-29'],
            'Earliest date'               => ['value' => '0001-01-01'],
            'Latest date'                 => ['value' => '9999-12-31'],
            'Date-time without zone'      => ['value' => '2023-01-15T10:30:00'],
            'Date-time with zone'         => ['value' => '2023-01-15T10:30:00Z'],
            'Date-time offset'            => ['value' => '2023-01-15T10:30:00+01:00'],
            'Date-time negative offset'   => ['value' => '2023-01-15T10:30:00-03:00'],
            'Date-time largest offset'    => ['value' => '2023-01-15T10:30:00+14:00'],
            'Date-time smallest offset'   => ['value' => '2023-01-15T10:30:00-14:00'],
            'Date-time offset below it'   => ['value' => '2023-01-15T10:30:00+13:59'],
            'Date-time fraction'          => ['value' => '2023-01-15T10:30:00.123Z'],
            'Date-time nanoseconds'       => ['value' => '2023-01-15T10:30:00.123456789Z'],
            'Last second of a day'        => ['value' => '2023-01-15T23:59:59Z'],
            'Earliest instant'            => ['value' => '0001-01-01T00:00:00Z'],
            'Earliest instant ahead'      => ['value' => '0001-01-01T01:00:00+01:00'],
            'Earliest instant half ahead' => ['value' => '0001-01-01T00:30:00+00:30'],
            'Earliest date behind UTC'    => ['value' => '0001-01-01T00:00:00-05:00'],
            'Latest instant'              => ['value' => '9999-12-31T23:59:59Z'],
            'Latest instant fraction'     => ['value' => '9999-12-31T23:59:59.999999999Z'],
            'Latest instant behind'       => ['value' => '9999-12-31T18:59:59-05:00'],
            'Latest instant half behind'  => ['value' => '9999-12-31T23:29:00-00:30'],
            'Latest instant zero offset'  => ['value' => '9999-12-31T23:59:59-00:00'],
            'Latest date ahead of UTC'    => ['value' => '9999-12-31T23:59:59+05:00'],
            'Latest instant microseconds' => ['value' => '9999-12-31T23:59:59.999999Z'],
            'Date-time microseconds'      => ['value' => '2026-09-14T09:00:00.000000'],
            'Space separator'             => ['value' => '2026-09-14 09:00:00'],
            'Space separator stored form' => ['value' => '2026-09-14 09:00:00.000000'],
            'Space separator with zone'   => ['value' => '2026-09-14 09:00:00Z'],
            'Space separator offset'      => ['value' => '2026-09-14 09:00:00-03:00'],
            'Space earliest instant'      => ['value' => '0001-01-01 00:00:00Z'],
            'Space latest instant'        => ['value' => '9999-12-31 23:59:59.999999Z']
        ];
    }

    public static function invalidTextsDataProvider(): array
    {
        return [
            'Free-form date'              => ['value' => 'not-a-date'],
            'Single-digit month'          => ['value' => '2023-1-15'],
            'Truncated date-time'         => ['value' => '2023-01-15T99'],
            'Date leading text'           => ['value' => 'x2023-01-15'],
            'Date trailing newline'       => ['value' => "2023-01-15\n"],
            'Date-time trailing newline'  => ['value' => "2023-01-15T10:30:00Z\n"],
            'Impossible day of month'     => ['value' => '2026-02-30'],
            'Leap day of a common year'   => ['value' => '2023-02-29'],
            'Thirteenth month'            => ['value' => '2026-13-01'],
            'Month zero'                  => ['value' => '2026-00-10'],
            'Day zero'                    => ['value' => '2026-01-00'],
            'Day thirty-two'              => ['value' => '2026-01-32'],
            'Year zero'                   => ['value' => '0000-01-01'],
            'Year zero date-time'         => ['value' => '0000-12-31T23:59:59Z'],
            'Hour twenty-four'            => ['value' => '2026-05-27T24:00:00Z'],
            'Hour ninety-nine'            => ['value' => '2026-05-27T99:00:00Z'],
            'Minute sixty'                => ['value' => '2026-05-27T10:60:00Z'],
            'Second sixty'                => ['value' => '2026-05-27T10:00:60Z'],
            'Offset hour twenty-four'     => ['value' => '2026-05-27T10:00:00+24:00'],
            'Offset above fourteen hours' => ['value' => '2026-05-27T10:00:00+14:01'],
            'Offset below fourteen hours' => ['value' => '2026-05-27T10:00:00-15:00'],
            'Offset hour twenty-three'    => ['value' => '2026-05-27T10:00:00+23:59'],
            'Offset minute sixty'         => ['value' => '2026-05-27T10:00:00+01:60'],
            'Largest offset minute sixty' => ['value' => '2026-05-27T10:00:00+23:60'],
            'Offset without colon'        => ['value' => '2026-05-27T10:00:00+0100'],
            'Fraction without digits'     => ['value' => '2026-05-27T10:00:00.Z'],
            'Fraction with ten digits'    => ['value' => '2026-05-27T10:00:00.1234567890Z'],
            'Before earliest instant'     => ['value' => '0001-01-01T00:59:00+01:00'],
            'Before earliest half ahead'  => ['value' => '0001-01-01T00:29:59+00:30'],
            'After latest instant'        => ['value' => '9999-12-31T22:00:00-05:00'],
            'After latest half behind'    => ['value' => '9999-12-31T23:30:00-00:30'],
            'After latest far behind'     => ['value' => '9999-12-31T23:59:59-14:00'],
            'Year zero microseconds'      => ['value' => '0000-12-31T23:59:59.999999Z'],
            'After latest seven digits'   => ['value' => '9999-12-31T10:00:00.1234567-14:00'],
            'Space after latest'          => ['value' => '9999-12-31 23:59:59-14:00'],
            'Space year zero'             => ['value' => '0000-12-31 23:59:59.999999Z'],
            'Space after latest fraction' => ['value' => '9999-12-31 10:00:00.1234567-14:00'],
            'Space hour twenty-four'      => ['value' => '2026-05-27 24:00:00'],
            'Two space separators'        => ['value' => '2026-09-14  09:00:00'],
            'Missing separator'           => ['value' => '2026-09-1409:00:00'],
            'Tab separator'               => ['value' => "2026-09-14\t09:00:00"],
            'Lowercase separator'         => ['value' => '2026-09-14t09:00:00Z'],
            'Underscore separator'        => ['value' => '2026-09-14_09:00:00'],
            'Date trailing space'         => ['value' => '2026-09-14 '],
            'Separator without time'      => ['value' => '2026-09-14T']
        ];
    }

    public static function writtenTextsDataProvider(): array
    {
        return [
            'In UTC'                      => ['value' => '2026-01-15T10:30:00Z', 'expected' => '2026-01-15 10:30:00'],
            'Date alone'                  => ['value' => '2026-01-15', 'expected' => '2026-01-15 00:00:00'],
            'Behind UTC'                  => [
                'value'    => '2026-01-15T22:30:00-03:00',
                'expected' => '2026-01-16 01:30:00'
            ],
            'Ahead of UTC'                => [
                'value'    => '2026-01-15 02:00:00+05:30',
                'expected' => '2026-01-14 20:30:00'
            ],
            'Without an offset'           => ['value' => '2026-01-15T10:30:00', 'expected' => '2026-01-15 10:30:00'],
            'Fraction as it came'         => [
                'value'    => '2026-01-15T10:30:00.123456789+01:00',
                'expected' => '2026-01-15 09:30:00.123456789'
            ]
        ];
    }
}
