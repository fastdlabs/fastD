<?php

declare(strict_types=1);

namespace tests\Context;

use FastD\Context\Context;
use FastD\Context\RequestContext;
use PHPUnit\Framework\TestCase;
use Swoole\Coroutine;

final class ContextTest extends TestCase
{
    public function testFpmStyleContextIsSetAndCleared(): void
    {
        $context = new Context();
        $request = RequestContext::create('request-1', 'trace-1');

        $context->set($request);

        $this->assertSame($request, $context->get());

        $context->clear();

        $this->assertNull($context->get());
    }

    public function testCoroutineContextIsIsolated(): void
    {
        if (!extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole extension is required.');
        }

        $context = new Context();
        $ids = [];

        Coroutine\run(function () use ($context, &$ids): void {
            Coroutine::create(function () use ($context, &$ids): void {
                $context->set(RequestContext::create('request-a', 'trace-a'));
                Coroutine::sleep(0.01);
                $ids[] = $context->get()?->requestId;
            });

            Coroutine::create(function () use ($context, &$ids): void {
                $context->set(RequestContext::create('request-b', 'trace-b'));
                $ids[] = $context->get()?->requestId;
            });
        });

        $this->assertSame(['request-b', 'request-a'], $ids);
    }

    public function testInvalidRequestIdIsRegenerated(): void
    {
        $request = RequestContext::create('bad id with spaces', 'trace');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $request->requestId);
        $this->assertSame('trace', $request->traceId);
    }

    public function testToArrayContainsContextFields(): void
    {
        $request = RequestContext::create('request-1', 'trace-1');
        $data = $request->toArray();

        $this->assertSame('request-1', $data['request_id']);
        $this->assertSame('trace-1', $data['trace_id']);
        $this->assertIsFloat($data['started_at']);
    }
}
