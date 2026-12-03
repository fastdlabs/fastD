<?php

namespace tests;

use FastD\Application;
use FastD\Server\CgiServer;
use PHPUnit\Framework\TestCase;

final class BadRequestTest extends TestCase
{
    private array $server = [];
    private array $post = [];
    private array $get = [];
    private array $cookie = [];
    private array $files = [];

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->post = $_POST;
        $this->get = $_GET;
        $this->cookie = $_COOKIE;
        $this->files = $_FILES;

        $_POST = [];
        $_GET = [];
        $_COOKIE = [];
        $_FILES = [];
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = $this->post;
        $_GET = $this->get;
        $_COOKIE = $this->cookie;
        $_FILES = $this->files;
    }

    public function testInvalidMethodReturnsBadRequest(): void
    {
        $_SERVER = $this->serverParams('KTUC');

        $response = $this->server()->input();

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('', (string)$response->getBody());
        $this->assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('content-type'));
    }

    public function testInvalidUriReturnsBadRequest(): void
    {
        $_SERVER = $this->serverParams('GET');
        $_SERVER['HTTP_HOST'] = 'example.com:99999';
        $_SERVER['SERVER_NAME'] = 'example.com';

        $response = $this->server()->input();

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testNormalRequestStillDispatches(): void
    {
        $_SERVER = $this->serverParams('GET');

        $server = $this->server();
        $server->bootstrap();

        $response = $server->input();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('hello', (string)$response->getBody());
    }

    private function server(): CgiServer
    {
        return new CgiServer('testing', new Application(include __DIR__ . '/app/bootstrap/fastcgi.php'));
    }

    private function serverParams(string $method): array
    {
        return [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => '/',
            'HTTP_HOST' => 'localhost',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => '80',
            'SERVER_PROTOCOL' => 'HTTP/1.1',
        ];
    }
}
