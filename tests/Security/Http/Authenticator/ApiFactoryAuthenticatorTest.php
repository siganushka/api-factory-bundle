<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Security\Http\Authenticator;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\Event\AuthenticationFailureEvent;
use Siganushka\ApiFactoryBundle\Event\AuthenticationSuccessEvent;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestAttributesUserProvider;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestAuthenticator;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestUserPersister;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestUserProvider;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final class ApiFactoryAuthenticatorTest extends TestCase
{
    public function testIsInteractive(): void
    {
        static::assertTrue($this->createAuthenticator()->isInteractive());
    }

    public function testSupports(): void
    {
        $authenticator = $this->createAuthenticator();

        static::assertTrue($authenticator->supports(Request::create('/login')));
        static::assertFalse($authenticator->supports(Request::create('/other')));

        $authenticator->setOptions(['check_path' => '/custom']);

        static::assertTrue($authenticator->supports(Request::create('/custom')));
        static::assertFalse($authenticator->supports(Request::create('/login')));
    }

    public function testSetOptionsMergesWithDefaultOptions(): void
    {
        $authenticator = $this->createAuthenticator();
        $authenticator->setOptions(['code_parameter' => 'auth_code', 'state_parameter' => 'auth_state']);

        $passport = $authenticator->authenticate(Request::create('/login?auth_code=custom_code&auth_state=custom_state'));

        static::assertInstanceOf(SelfValidatingPassport::class, $passport);
        static::assertSame('custom_code', $authenticator->lastCode);
    }

    public function testStartAddsStateToken(): void
    {
        $response = $this->createAuthenticator()->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/login?state=csrf_token', $response->getTargetUrl());
    }

    public function testStartWithoutStateEnabled(): void
    {
        $authenticator = $this->createAuthenticator();
        $authenticator->setOptions(['state_enabled' => false]);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/login', $response->getTargetUrl());
    }

    public function testStartKeepsExistingState(): void
    {
        $authenticator = $this->createAuthenticator();
        $authenticator->setOptions(['check_path' => '/login?state=preset']);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/login?state=preset', $response->getTargetUrl());
    }

    public function testStartAddsStateBeforeFragment(): void
    {
        $authenticator = $this->createAuthenticator();
        $authenticator->setOptions(['check_path' => '/login#fragment']);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/login?state=csrf_token#fragment', $response->getTargetUrl());
    }

    public function testAuthenticate(): void
    {
        $authenticator = $this->createAuthenticator();

        $passport = $authenticator->authenticate(Request::create('/login?code=auth_code&state=csrf_token'));

        static::assertInstanceOf(SelfValidatingPassport::class, $passport);
        static::assertSame('auth_code', $authenticator->lastCode);

        $badge = $passport->getBadge(UserBadge::class);
        static::assertInstanceOf(UserBadge::class, $badge);
        static::assertSame('test_user', $badge->getUserIdentifier());
        static::assertSame(['id' => 'test_user'], $badge->getAttributes());
    }

    public function testAuthenticateReadsCodeFromRequestBody(): void
    {
        $authenticator = $this->createAuthenticator();

        $authenticator->authenticate(Request::create('/login', 'POST', [
            'code' => 'body_code',
            'state' => 'csrf_token',
        ]));

        static::assertSame('body_code', $authenticator->lastCode);
    }

    public function testAuthenticateReadsCodeFromJsonPayload(): void
    {
        $authenticator = $this->createAuthenticator();

        $request = Request::create(
            '/login',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['code' => 'payload_code', 'state' => 'csrf_token'], \JSON_THROW_ON_ERROR)
        );

        $authenticator->authenticate($request);

        static::assertSame('payload_code', $authenticator->lastCode);
    }

    public function testAuthenticateWithInvalidState(): void
    {
        $authenticator = $this->createAuthenticator();
        $authenticator->csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $authenticator->csrfTokenManager->method('isTokenValid')->willReturn(false);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('The state is invalid.');

        $authenticator->authenticate(Request::create('/login?code=auth_code&state=invalid'));
    }

    public function testAuthenticateWithoutState(): void
    {
        $authenticator = $this->createAuthenticator();

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('The state not found.');

        $authenticator->authenticate(Request::create('/login?code=auth_code'));
    }

    public function testAuthenticateWithoutCode(): void
    {
        $authenticator = $this->createAuthenticator();

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('The code not found.');

        $authenticator->authenticate(Request::create('/login?state=csrf_token'));
    }

    public function testAuthenticateWithInvalidCode(): void
    {
        $authenticator = $this->createAuthenticator();

        $exception = new \RuntimeException('Unable to resolve the code.');
        $authenticator->exception = $exception;

        try {
            $authenticator->authenticate(Request::create('/login?code=auth_code&state=csrf_token'));
            static::fail('Expected a BadCredentialsException to be thrown.');
        } catch (BadCredentialsException $exception) {
            static::assertSame('The code is invalid.', $exception->getMessage());
            static::assertSame($authenticator->exception, $exception->getPrevious());
        }
    }

    public function testUserLoaderUsesUserProvider(): void
    {
        $authenticator = $this->createAuthenticator();

        $userProvider = new TestUserProvider();
        $authenticator->setUserProvider($userProvider);

        $user = $this->createUserBadge($authenticator, ['id' => 'test_user'])->getUser();

        static::assertSame('test_user', $user->getUserIdentifier());
        static::assertSame('test_user', $userProvider->userIdentifier);
        static::assertSame(1, $userProvider->argumentCount);
    }

    public function testUserLoaderUsesAttributesBasedUserProvider(): void
    {
        $authenticator = $this->createAuthenticator();

        $userProvider = new TestAttributesUserProvider();
        $authenticator->setUserProvider($userProvider);

        $user = $this->createUserBadge($authenticator, ['id' => 'test_user'])->getUser();

        static::assertSame('test_user', $user->getUserIdentifier());
        static::assertSame('test_user', $userProvider->userIdentifier);
        static::assertSame(['id' => 'test_user'], $userProvider->attributes);
        static::assertSame(2, $userProvider->argumentCount);
    }

    public function testUserLoaderPersistsUserWhenNotFound(): void
    {
        $authenticator = $this->createAuthenticator();

        $userProvider = new TestUserProvider();
        $userProvider->exception = new UserNotFoundException();
        $authenticator->setUserProvider($userProvider);

        $userPersister = new TestUserPersister();
        $userPersister->user = new InMemoryUser('test_user', null);
        $authenticator->setUserPersister($userPersister);

        $user = $this->createUserBadge($authenticator, ['id' => 'test_user'])->getUser();

        static::assertSame('test_user', $user->getUserIdentifier());
        static::assertSame([['test_user', ['id' => 'test_user']]], $userPersister->calls);
    }

    public function testUserLoaderThrowsWhenPersistedUserNotFound(): void
    {
        $authenticator = $this->createAuthenticator();

        $userProvider = new TestUserProvider();
        $userProvider->exception = new UserNotFoundException();
        $authenticator->setUserProvider($userProvider);

        $userPersister = new TestUserPersister();
        $authenticator->setUserPersister($userPersister);

        $badge = $this->createUserBadge($authenticator, ['id' => 'test_user']);

        try {
            $badge->getUser();
            static::fail('Expected a UserNotFoundException to be thrown.');
        } catch (UserNotFoundException) {
            static::assertSame([['test_user', ['id' => 'test_user']]], $userPersister->calls);
        }
    }

    public function testOnAuthenticationSuccessRedirectsToTargetPath(): void
    {
        $authenticator = $this->createAuthenticator();

        $eventDispatcher = new EventDispatcher();
        $authenticator->eventDispatcher = $eventDispatcher;

        /** @var AuthenticationSuccessEvent|null $dispatchedEvent */
        $dispatchedEvent = null;
        $eventDispatcher->addListener(
            AuthenticationSuccessEvent::getName(TestAuthenticator::class),
            static function (AuthenticationSuccessEvent $event) use (&$dispatchedEvent): void {
                $dispatchedEvent = $event;
            }
        );

        $request = $this->createRequestWithSession('/login');
        $request->getSession()->set('_security.main.target_path', '/target');

        $token = $this->createMock(TokenInterface::class);

        $response = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/target', $response->getTargetUrl());

        static::assertInstanceOf(AuthenticationSuccessEvent::class, $dispatchedEvent);
        static::assertSame($request, $dispatchedEvent->getRequest());
        static::assertSame($response, $dispatchedEvent->getResponse());
        static::assertSame($token, $dispatchedEvent->getToken());
    }

    public function testOnAuthenticationSuccessRedirectsToSuccessPath(): void
    {
        $authenticator = $this->createAuthenticator();

        $request = $this->createRequestWithSession('/login');
        $token = $this->createMock(TokenInterface::class);

        $response = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/', $response->getTargetUrl());
    }

    public function testOnAuthenticationSuccessUsesEventResponse(): void
    {
        $authenticator = $this->createAuthenticator();

        $eventDispatcher = new EventDispatcher();
        $authenticator->eventDispatcher = $eventDispatcher;

        $modifiedResponse = new Response('modified', Response::HTTP_ACCEPTED);
        $eventDispatcher->addListener(
            AuthenticationSuccessEvent::getName(TestAuthenticator::class),
            static function (AuthenticationSuccessEvent $event) use ($modifiedResponse): void {
                $event->setResponse($modifiedResponse);
            }
        );

        $request = $this->createRequestWithSession('/login');
        $token = $this->createMock(TokenInterface::class);

        $response = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        static::assertSame($modifiedResponse, $response);
    }

    public function testOnAuthenticationFailureRedirectsToFailurePath(): void
    {
        $authenticator = $this->createAuthenticator();

        $eventDispatcher = new EventDispatcher();
        $authenticator->eventDispatcher = $eventDispatcher;

        /** @var AuthenticationFailureEvent|null $dispatchedEvent */
        $dispatchedEvent = null;
        $eventDispatcher->addListener(
            AuthenticationFailureEvent::getName(TestAuthenticator::class),
            static function (AuthenticationFailureEvent $event) use (&$dispatchedEvent): void {
                $dispatchedEvent = $event;
            }
        );

        $request = $this->createRequestWithSession('/login');
        $exception = new BadCredentialsException();

        $response = $authenticator->onAuthenticationFailure($request, $exception);

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame('http://localhost/', $response->getTargetUrl());
        static::assertSame($exception, $request->getSession()->get(SecurityRequestAttributes::AUTHENTICATION_ERROR));

        static::assertInstanceOf(AuthenticationFailureEvent::class, $dispatchedEvent);
        static::assertSame($exception, $dispatchedEvent->getException());
        static::assertSame($response, $dispatchedEvent->getResponse());
    }

    public function testOnAuthenticationFailureUsesEventResponse(): void
    {
        $authenticator = $this->createAuthenticator();

        $eventDispatcher = new EventDispatcher();
        $authenticator->eventDispatcher = $eventDispatcher;

        $modifiedResponse = new Response('modified', Response::HTTP_BAD_REQUEST);
        $eventDispatcher->addListener(
            AuthenticationFailureEvent::getName(TestAuthenticator::class),
            static function (AuthenticationFailureEvent $event) use ($modifiedResponse): void {
                $event->setResponse($modifiedResponse);
            }
        );

        $request = $this->createRequestWithSession('/login');

        $response = $authenticator->onAuthenticationFailure($request, new BadCredentialsException());

        static::assertSame($modifiedResponse, $response);
    }

    private function createAuthenticator(): TestAuthenticator
    {
        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('getToken')->willReturn(new CsrfToken(TestAuthenticator::class, 'csrf_token'));
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        $authenticator = new TestAuthenticator();
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->csrfTokenManager = $csrfTokenManager;
        $authenticator->eventDispatcher = new EventDispatcher();

        return $authenticator;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function createUserBadge(TestAuthenticator $authenticator, array $attributes): UserBadge
    {
        $authenticator->userAttributes = $attributes;

        $passport = $authenticator->authenticate(Request::create('/login?code=auth_code&state=csrf_token'));

        $badge = $passport->getBadge(UserBadge::class);
        static::assertInstanceOf(UserBadge::class, $badge);

        return $badge;
    }

    private function createRequestWithSession(string $uri): Request
    {
        $request = Request::create($uri);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }
}
