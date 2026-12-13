<?php

declare(strict_types=1);

namespace tests;

use FastD\Http\Session\FileSessionLock;
use FastD\Http\Session\Handler\NativeFileSessionHandler;
use FastD\Http\Session\Handler\SwooleTableSessionHandler;
use FastD\ServiceProvider\SessionServiceProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class SessionLockSelectionTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(FileSessionLock::class)) {
            $this->markTestSkipped('fastd/http with session locks is required.');
        }
    }

    public function testSwooleTableUsesCrossWorkerFileLock(): void
    {
        $lock = $this->createLock(SwooleTableSessionHandler::class);

        $this->assertInstanceOf(FileSessionLock::class, $lock);
    }

    public function testNativeFileUsesFileLock(): void
    {
        $lock = $this->createLock(NativeFileSessionHandler::class);

        $this->assertInstanceOf(FileSessionLock::class, $lock);
    }

    public function testFpmNativeFileUsesFileLock(): void
    {
        $lock = $this->createLock(NativeFileSessionHandler::class, 'fpm');

        $this->assertInstanceOf(FileSessionLock::class, $lock);
    }

    private function createLock(string $handler, string $runtime = 'swoole'): object
    {
        $method = new ReflectionMethod(SessionServiceProvider::class, 'createSessionLock');
        $method->setAccessible(true);

        return $method->invoke(
            new SessionServiceProvider(),
            $runtime,
            $handler,
            ['lock' => ['path' => sys_get_temp_dir()]],
        );
    }
}
