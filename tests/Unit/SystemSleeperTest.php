<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Time\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Time\SystemSleeper;

final class SystemSleeperTest extends TestCase
{
    #[DataProvider('delays')]
    public function testSleepWhenDelayGivenThenPausesWholeSecondsAndTheRemainder(
        int $microseconds,
        array $expectedPauses
    ): void {
        /** @Given a record of the pauses */
        $pauses = [];

        /** @And a system sleeper pausing into that record */
        $sleeper = SystemSleeper::using(
            pauseSeconds: static function (int $seconds) use (&$pauses): void {
                $pauses[] = ['seconds' => $seconds];
            },
            pauseMicroseconds: static function (int $microseconds) use (&$pauses): void {
                $pauses[] = ['microseconds' => $microseconds];
            }
        );

        /** @When sleeping the delay */
        $sleeper->sleep(microseconds: $microseconds);

        /** @Then the delay was paused as whole seconds and a sub-second remainder */
        self::assertSame($expectedPauses, $pauses);
    }

    public function testSleepWhenCreatedAndADelayUnderASecondGivenThenPausesAtLeastThatLong(): void
    {
        /** @Given a system sleeper pausing through sleep() and usleep() */
        $sleeper = SystemSleeper::create();

        /** @And the moment before sleeping */
        $start = hrtime(true);

        /** @When sleeping one hundred milliseconds */
        $sleeper->sleep(microseconds: 100000);

        /** @Then at least ninety milliseconds went by */
        self::assertGreaterThanOrEqual(90000000, (hrtime(true) - $start));
    }

    public function testSleepWhenCreatedAndADelayJustOverASecondGivenThenPausesAtLeastASecond(): void
    {
        /** @Given a system sleeper pausing through sleep() and usleep() */
        $sleeper = SystemSleeper::create();

        /** @And the moment before sleeping */
        $start = hrtime(true);

        /** @When sleeping one second and one hundred microseconds */
        $sleeper->sleep(microseconds: 1000100);

        /** @Then at least a second went by */
        self::assertGreaterThanOrEqual(1000000000, (hrtime(true) - $start));
    }

    public static function delays(): array
    {
        return [
            'Exactly one second'                   => [
                'microseconds'   => 1000000,
                'expectedPauses' => [['seconds' => 1], ['microseconds' => 0]]
            ],
            'Below a second'                       => [
                'microseconds'   => 250000,
                'expectedPauses' => [['microseconds' => 250000]]
            ],
            'Above what sleep accepts'             => [
                'microseconds'   => 2147483649000000,
                'expectedPauses' => [['seconds' => 2147483647], ['seconds' => 2], ['microseconds' => 0]]
            ],
            'Above what a microsecond count holds' => [
                'microseconds'   => 4294967301,
                'expectedPauses' => [['seconds' => 4294], ['microseconds' => 967301]]
            ]
        ];
    }
}
