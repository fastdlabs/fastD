<?php

declare(strict_types=1);

namespace app\Listener;

use FastD\Swoole\Event\Server\MessageEvent;
use FastD\Swoole\Event\Server\ReceiveEvent;
use FastD\Swoole\Listener\SwooleEventListener;

final class WebSocketTestListener extends SwooleEventListener
{
    public function listen(): iterable
    {
        return [MessageEvent::class, ReceiveEvent::class];
    }

    public function process(object $event): void
    {
    }
}
