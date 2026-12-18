<?php

declare(strict_types=1);

namespace tests\Context;

use FastD\Context\Context;
use FastD\Context\RequestContext;
use FastD\Context\RequestContextMiddleware;
use FastD\Http\Request\ServerRequest;
use FastD\Http\Response\Text;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class RequestContextMiddlewareTest extends TestCase
{
    public function testRequestContextIsAttachedAndCleared(): void
    {
        $context = new Context();
        $middleware = new RequestContextMiddleware($context);
        $seen = null;

        $handler = new class implements RequestHandlerInterface {
            public ?RequestContext $context = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->context = $request->getAttribute(RequestContextMiddleware::ATTRIBUTE);

                return new Text();
            }
        };

        $request = (new ServerRequest('GET', 'http://example.com/'))
            ->withHeader('X-Request-Id', 'request-1')
            ->withHeader('X-Trace-Id', 'trace-1');

        $middleware->process($request, $handler);

        $this->assertSame('request-1', $handler->context?->requestId);
        $this->assertSame('trace-1', $handler->context?->traceId);
        $this->assertNull($context->get());
    }

    public function testContextIsClearedWhenHandlerThrows(): void
    {
        $context = new Context();
        $middleware = new RequestContextMiddleware($context);

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                throw new RuntimeException('failed');
            }
        };

        try {
            $middleware->process(new ServerRequest('GET', 'http://example.com/'), $handler);
        } catch (RuntimeException) {
            // Expected.
        }

        $this->assertNull($context->get());
    }
}
