<?php

declare(strict_types=1);

namespace FastD\Log;

use FastD\Context\Context;
use Monolog\LogRecord;

class RequestContextProcessor
{
    public function __construct(private Context $context)
    {
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        $context = $this->context->get();

        if ($context === null) {
            return $record;
        }

        $record->extra['request_id'] = $context->requestId;
        $record->extra['trace_id'] = $context->traceId;

        return $record;
    }
}
