<?php

declare(strict_types=1);

namespace FastD\Log;

use Monolog\Handler\HandlerInterface;
use Monolog\LogRecord;
use SplQueue;
use Swoole\Coroutine;
use Throwable;

/**
 * Queue log records to a background coroutine while the request is running.
 *
 * When no coroutine is available or the queue is full, the wrapped handler is
 * called synchronously so logging never silently drops a record.
 */
class SwooleAsyncHandler implements HandlerInterface
{
    private ?SplQueue $queue = null;

    private bool $running = false;

    public function __construct(
        private HandlerInterface $handler,
        private int $capacity = 1024,
        private float $pollInterval = 0.001,
    ) {
        if ($this->capacity < 1) {
            throw new \InvalidArgumentException('Async log channel capacity must be at least 1.');
        }
    }

    public function isHandling(LogRecord $record): bool
    {
        return $this->handler->isHandling($record);
    }

    public function handle(LogRecord $record): bool
    {
        if (!class_exists(Coroutine::class) || Coroutine::getCid() <= 0) {
            return $this->handler->handle($record);
        }

        $this->start();

        if ($this->queue === null || $this->queue->count() >= $this->capacity) {
            return $this->handler->handle($record);
        }

        $this->queue->enqueue($record);

        return false;
    }

    public function handleBatch(array $records): void
    {
        foreach ($records as $record) {
            $this->handle($record);
        }
    }

    public function close(): void
    {
        $this->running = false;
        $this->handler->close();
    }

    private function start(): void
    {
        if ($this->running) {
            return;
        }

        $this->running = true;
        $this->queue = new SplQueue();

        Coroutine::create(function (): void {
            $idleSince = microtime(true);

            while ($this->running) {
                if ($this->queue !== null && !$this->queue->isEmpty()) {
                    $record = $this->queue->dequeue();
                    $idleSince = microtime(true);

                    if ($record instanceof LogRecord) {
                        try {
                            $this->handler->handle($record);
                        } catch (Throwable) {
                            // Logging must never break the request path.
                        }
                    }

                    continue;
                }

                if (microtime(true) - $idleSince >= 0.01) {
                    break;
                }

                Coroutine::sleep($this->pollInterval);
            }

            $this->running = false;
        });
    }
}
