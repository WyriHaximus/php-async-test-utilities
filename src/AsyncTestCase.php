<?php

declare(strict_types=1);

namespace WyriHaximus\AsyncTestUtilities;

use Closure;
use WyriHaximus\React\PHPUnit\RunTestsInFibersTrait;
use WyriHaximus\TestUtilities\TestCase;

use function React\Async\delay;

abstract class AsyncTestCase extends TestCase
{
    use RunTestsInFibersTrait;

    /**
     * Waits for something to happen instead of for a fixed time: as fast as it happens when all is well, and patient when a CI
     * runner stalls a moment. Counts polls instead of reading the clock, so one long stall uses up a single poll, and the timers
     * that became due during it fire in the polls that remain. Returns once `$condition` holds or the polls run out, so the
     * assertion after it tells what went wrong. Keep `$timeoutSeconds` below the test's `TimeOut`, or that ends the test first.
     *
     * @param Closure(): bool $condition
     */
    final protected static function waitUntil(Closure $condition, float $timeoutSeconds, float $pollSeconds = 0.01): void
    {
        for ($polls = 0; ! $condition() && $polls < $timeoutSeconds / $pollSeconds; $polls++) {
            delay($pollSeconds);
        }
    }
}
