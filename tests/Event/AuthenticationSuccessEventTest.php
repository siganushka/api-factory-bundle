<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Event;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\Event\AuthenticationSuccessEvent;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestAuthenticator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

final class AuthenticationSuccessEventTest extends TestCase
{
    public function testGetToken(): void
    {
        $request = Request::create('/login');
        $response = new Response();
        $token = $this->createMock(TokenInterface::class);

        $event = new AuthenticationSuccessEvent($request, $response, $token);

        static::assertSame($request, $event->getRequest());
        static::assertSame($response, $event->getResponse());
        static::assertSame($token, $event->getToken());
    }

    public function testGetName(): void
    {
        static::assertSame(
            TestAuthenticator::class.'.authentication_success',
            AuthenticationSuccessEvent::getName(TestAuthenticator::class)
        );
    }
}
