<?php

declare(strict_types=1);

namespace FastD\Context;

class RequestContext
{
    public function __construct(
        public readonly string $requestId,
        public readonly string $traceId,
        public readonly float $startedAt,
    ) {
    }

    public static function create(?string $requestId = null, ?string $traceId = null): self
    {
        return new self(
            self::normalizeId($requestId),
            self::normalizeId($traceId),
            microtime(true),
        );
    }

    /**
     * @return array{request_id: string, trace_id: string, started_at: float}
     */
    public function toArray(): array
    {
        return [
            'request_id' => $this->requestId,
            'trace_id' => $this->traceId,
            'started_at' => $this->startedAt,
        ];
    }

    private static function normalizeId(?string $value): string
    {
        if ($value !== null && preg_match('/^[A-Za-z0-9._-]{1,64}$/', $value) === 1) {
            return $value;
        }

        return bin2hex(random_bytes(16));
    }
}
