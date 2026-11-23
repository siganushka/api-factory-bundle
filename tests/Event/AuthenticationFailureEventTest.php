<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Event;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\Event\AuthenticationFailureEvent;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestAuthenticator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class AuthenticationFailureEventTest extends TestCase
{
    public function testGetException(): void
    {
        $request = Request::create('/login');
        $response = new Response();
        $exception = new BadCredentialsException();

        $event = new AuthenticationFailureEvent($request, $response, $exception);

        static::assertSame($request, $event->getRequest());
        static::assertSame($response, $event->getResponse());
        static::assertSame($exception, $event->getException());
    }

    public function testGetName(): void
    {
        static::assertSame(
            TestAuthenticator::class.'.authentication_failure',
            AuthenticationFailureEvent::getName(TestAuthenticator::class)
        );
    }
}
