<?php

return [
    'servers' => [
        'http' => [
            'host' => '127.0.0.1',
            'port' => 9999,
            'listener' => \FastD\Listener\Server\SwHttpListener::class,
        ],
        'ws' => [
            'host' => '127.0.0.1',
            'port' => 9998,
            'protocol' => 'ws',
            'listener' => \app\Listener\WebSocketTestListener::class,
        ],
    ],
    'listeners' => [
        \FastD\Swoole\Listener\Server\WorkerListener::class,
    ],
    'options' => [
        'log_level' => 5,
        'worker_num' => 1,
        'pid_file' => '/tmp/fastd-swoole-ws-test.pid',
        'log_file' => '/tmp/fastd-swoole-ws-test.log',
    ],
];
