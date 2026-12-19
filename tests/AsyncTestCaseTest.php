<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\AsyncTestUtilities;

use ArrayObject;
use Fiber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use React\EventLoop\Loop;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;
use WyriHaximus\AsyncTestUtilities\TimeOut;

use function count;
use function React\Async\async;
use function React\Async\await;
use function React\Promise\Timer\sleep;
use function usleep;

#[TimeOut(1)]
final class AsyncTestCaseTest extends AsyncTestCase
{
    #[TimeOut(0.1)]
    #[Test]
    public function allTestsAreRanInAFiber(): void
    {
        self::expectOutputString('ab');

        Loop::futureTick(async(static function (): void {
            echo 'a';
        }));

        await(sleep(0.01));

        echo 'b';
    }

    #[Test]
    public function fiberGetCurrentReturnsAFiberInstance(): void
    {
        self::assertInstanceOf(Fiber::class, Fiber::getCurrent());
    }

    #[Test]
    public function waitUntilStopsLookingOnceTheConditionHolds(): void
    {
        $checks = new ArrayObject();

        self::waitUntil(static function () use ($checks): bool {
            $checks[] = true;

            return count($checks) === 3;
        }, 0.5);

        self::assertCount(3, $checks);
    }

    #[Test]
    public function waitUntilLetsTheLoopRunBetweenLooks(): void
    {
        $happened = new ArrayObject();
        Loop::addTimer(0.05, static function () use ($happened): void {
            $happened[] = true;
        });

        self::waitUntil(static fn (): bool => count($happened) > 0, 0.5);

        self::assertCount(1, $happened);
    }

    #[Test]
    public function waitUntilKeepsLookingAfterTheLoopStalledForLongerThanTheTimeout(): void
    {
        $happened = new ArrayObject();
        Loop::addTimer(0.02, static function () use ($happened): void {
            $happened[] = true;
        });
        Loop::futureTick(static function (): void {
            // Blocks on purpose, like a busy CI runner: nothing runs while the clock moves on, so the timer above fires late.
            // A non-blocking sleep would let it fire on time, and the test would pass even if waitUntil read the clock.
            usleep(200_000); // @phpstan-ignore wyrihaximus.reactphp.blocking.function.usleep
        });

        self::waitUntil(static fn (): bool => count($happened) > 0, 0.05);

        self::assertCount(1, $happened);
    }

    /** @return iterable<string, array{0: int, 1: float, 2?: float}> */
    public static function budgetsThatRunOut(): iterable
    {
        yield 'no time to wait' => [1, 0.0];
        yield 'less than one poll' => [2, 0.002];
        yield 'several polls' => [6, 0.042];
        yield 'a whole number of polls' => [3, 0.25, 0.125];
        yield 'a poll interval of its own' => [5, 0.1, 0.03];
        yield 'a negative timeout' => [1, -1.0];
    }

    #[DataProvider('budgetsThatRunOut')]
    #[Test]
    public function waitUntilLooksOnceAndThenAfterEveryPollUntilTheTimeoutRunsOut(int $expectedChecks, float ...$budget): void
    {
        $checks = new ArrayObject();

        self::waitUntil(static function () use ($checks): bool {
            $checks[] = false;

            return false;
        }, ...$budget);

        self::assertCount($expectedChecks, $checks);
    }
}
