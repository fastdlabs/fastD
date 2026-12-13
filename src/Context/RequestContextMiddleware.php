<?php

declare(strict_types=1);

namespace FastD\Context;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RequestContextMiddleware implements MiddlewareInterface
{
    public const ATTRIBUTE = 'request_context';

    public function __construct(private Context $context)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getAttribute(self::ATTRIBUTE) instanceof RequestContext) {
            return $handler->handle($request);
        }

        $context = RequestContext::create(
            $request->getHeaderLine('X-Request-Id') ?: null,
            $request->getHeaderLine('X-Trace-Id') ?: null,
        );

        $this->context->set($context);

        try {
            return $handler->handle($request->withAttribute(self::ATTRIBUTE, $context));
        } finally {
            $this->context->clear();
        }
    }
}
