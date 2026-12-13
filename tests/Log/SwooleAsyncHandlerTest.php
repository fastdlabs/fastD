<?php

declare(strict_types=1);

namespace tests\Log;

use FastD\Log\SwooleAsyncHandler;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Swoole\Coroutine;

final class SwooleAsyncHandlerTest extends TestCase
{
    public function testNonCoroutineLoggingFallsBackToSynchronousHandler(): void
    {
        $sink = new TestHandler();
        $logger = new Logger('test', [new SwooleAsyncHandler($sink)]);

        $logger->info('sync');

        $this->assertTrue($sink->hasInfo('sync'));
    }

    public function testCoroutineLoggingIsForwardedByBackgroundCoroutine(): void
    {
        if (!extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole extension is required.');
        }

        $sink = new TestHandler();
        $logger = new Logger('test', [new SwooleAsyncHandler($sink)]);

        Coroutine\run(function () use ($logger): void {
            $logger->info('async');
            Coroutine::sleep(0.02);
        });

        $this->assertTrue($sink->hasInfo('async'));
    }

    public function testQueueFullFallsBackToSynchronousHandler(): void
    {
        if (!extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole extension is required.');
        }

        $sink = new TestHandler();
        $handler = new SwooleAsyncHandler($sink, 1, 0.001);
        $logger = new Logger('test', [$handler]);

        Coroutine\run(function () use ($logger): void {
            $logger->info('first');
            $logger->info('second');
        });

        $this->assertTrue($sink->hasInfo('first') || $sink->hasInfo('second'));
    }

    public function testInvalidCapacityThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SwooleAsyncHandler(new TestHandler(), 0);
    }
}
