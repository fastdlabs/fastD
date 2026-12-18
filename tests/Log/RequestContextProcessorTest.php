<?php

declare(strict_types=1);

namespace tests\Log;

use FastD\Context\Context;
use FastD\Context\RequestContext;
use FastD\Log\RequestContextProcessor;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class RequestContextProcessorTest extends TestCase
{
    public function testRequestContextIsAddedToLogExtra(): void
    {
        $context = new Context();
        $context->set(RequestContext::create('request-1', 'trace-1'));

        $handler = new TestHandler();
        $logger = new Logger('test', [$handler]);
        $logger->pushProcessor(new RequestContextProcessor($context));
        $logger->info('hello');

        $record = $handler->getRecords()[0];

        $this->assertSame('request-1', $record->extra['request_id']);
        $this->assertSame('trace-1', $record->extra['trace_id']);
        $this->assertSame(Level::Info, $record->level);
    }
}
