<?php

namespace tests;

use FastD\Application;
use FastD\Http\ClientResolver;
use Psr\Http\Client\ClientInterface;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

class ApplicationTest extends TestCase
{
    public function testApplicationBootstrap()
    {
        $application = new Application(include __DIR__ . '/app/bootstrap/fastcgi.php');
        $application->bootstrap('testing');
        $this->assertEquals('fastd', $application->getName());
        $this->assertInstanceOf(Logger::class, $application->get('logger'));
        $this->assertEquals('testing', $application->getRuntime());
    }

    public function testHttpClientResolverIsRegistered(): void
    {
        $application = new Application(include __DIR__ . '/app/bootstrap/fastcgi.php');
        $application->bootstrap('testing');

        $this->assertInstanceOf(ClientResolver::class, $application->get('http.client'));
        $this->assertSame($application->get('http.client'), $application->get(ClientInterface::class));
    }
}
