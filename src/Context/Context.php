<?php

declare(strict_types=1);

namespace FastD\Context;

class Context
{
    private ?RequestContext $fallback = null;

    public function set(RequestContext $context): void
    {
        $coroutine = $this->coroutineClass();

        if ($coroutine !== null && $coroutine::getCid() > 0) {
            $coroutine::getContext()['fastd.request_context'] = $context;

            return;
        }

        $this->fallback = $context;
    }

    public function get(): ?RequestContext
    {
        $coroutine = $this->coroutineClass();

        if ($coroutine !== null && $coroutine::getCid() > 0) {
            $context = $coroutine::getContext()['fastd.request_context'] ?? null;

            return $context instanceof RequestContext ? $context : null;
        }

        return $this->fallback;
    }

    public function clear(): void
    {
        $coroutine = $this->coroutineClass();

        if ($coroutine !== null && $coroutine::getCid() > 0) {
            unset($coroutine::getContext()['fastd.request_context']);

            return;
        }

        $this->fallback = null;
    }

    /**
     * @return class-string|null
     */
    private function coroutineClass(): ?string
    {
        return class_exists('Swoole\\Coroutine') ? 'Swoole\\Coroutine' : null;
    }
}
