<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Event;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\Event\AuthenticationEvent;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticationEventTest extends TestCase
{
    public function testGetRequestAndResponse(): void
    {
        $request = Request::create('/login');
        $response = new Response('original');

        $event = new AuthenticationEvent($request, $response);

        static::assertSame($request, $event->getRequest());
        static::assertSame($response, $event->getResponse());
    }

    public function testSetResponse(): void
    {
        $event = new AuthenticationEvent(Request::create('/login'), new Response());

        $response = new Response('modified');
        static::assertSame($event, $event->setResponse($response));
        static::assertSame($response, $event->getResponse());
    }
}
