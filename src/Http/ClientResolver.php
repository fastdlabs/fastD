<?php

declare(strict_types=1);

namespace FastD\Http;

use FastD\Http\Request\Client;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Resolve a PSR-18 client at request time.
 *
 * Resolving the concrete client here, instead of at bootstrap, keeps the
 * cURL client for FPM and selects the coroutine client inside Swoole.
 */
class ClientResolver implements ClientInterface
{
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $factory = 'FastD\\Http\\Request\\ClientFactory';

        if (class_exists($factory)) {
            $client = call_user_func([$factory, 'create']);

            if ($client instanceof ClientInterface) {
                return $client->sendRequest($request);
            }
        }

        return (new Client())->sendRequest($request);
    }
}
