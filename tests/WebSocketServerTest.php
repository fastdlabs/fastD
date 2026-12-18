<?php

namespace tests;

use FastD\Application;
use FastD\Server\SwServer;
use PHPUnit\Framework\TestCase;

final class WebSocketServerTest extends TestCase
{
    public function testWebSocketProtocolIsPassedAndSelectsWebSocketMaster(): void
    {
        $runtime = new SwServer('testing', new Application(include __DIR__ . '/app/bootstrap/swoole-ws.php'));
        $runtime->bootstrap();

        $property = new \ReflectionProperty($runtime, 'server');
        $property->setAccessible(true);
        $server = $property->getValue($runtime);

        $this->assertInstanceOf(\FastD\Swoole\Server::class, $server);
        $this->assertSame(['http', 'ws'], array_column($server->listens, 'protocol'));
        $this->assertSame('ws', $server->listens[1]['protocol']);
    }


    public function testEnvironmentPidAndLogPathsOverrideOptions(): void
    {
        $pid = '/tmp/fastd-env-' . bin2hex(random_bytes(4)) . '.pid';
        $log = '/tmp/fastd-env-' . bin2hex(random_bytes(4)) . '.log';
        putenv('FASTD_PID_FILE=' . $pid);
        putenv('FASTD_LOG_FILE=' . $log);

        try {
            $runtime = new SwServer('testing', new Application(include __DIR__ . '/app/bootstrap/swoole-ws.php'));
            $runtime->bootstrap();

            $property = new \ReflectionProperty($runtime, 'server');
            $property->setAccessible(true);
            $server = $property->getValue($runtime);

            $this->assertSame($pid, $server->setting['pid_file']);
            $this->assertSame($log, $server->setting['log_file']);
        } finally {
            putenv('FASTD_PID_FILE');
            putenv('FASTD_LOG_FILE');
        }
    }

    public function testConfiguredPidAndLogPathsArePreserved(): void
    {
        $runtime = new SwServer('testing', new Application(include __DIR__ . '/app/bootstrap/swoole-ws.php'));
        $runtime->bootstrap();

        $property = new \ReflectionProperty($runtime, 'server');
        $property->setAccessible(true);
        $server = $property->getValue($runtime);

        $this->assertSame('/tmp/fastd-swoole-ws-test.pid', $server->setting['pid_file']);
        $this->assertSame('/tmp/fastd-swoole-ws-test.log', $server->setting['log_file']);
    }
}
