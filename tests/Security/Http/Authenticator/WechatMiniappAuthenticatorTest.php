<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Security\Http\Authenticator;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\Wechat\Configuration;
use Siganushka\ApiFactory\Wechat\Miniapp\SessionKey;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\WechatMiniappAuthenticator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;

final class WechatMiniappAuthenticatorTest extends TestCase
{
    public function testStartReturnsJsonError(): void
    {
        $authenticator = new WechatMiniappAuthenticator($this->createConfiguration(), new SessionKey());
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->setOptions(['code_parameter' => 'jscode']);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(JsonResponse::class, $response);
        static::assertSame(JsonResponse::HTTP_UNAUTHORIZED, $response->getStatusCode());
        static::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
        static::assertSame('{"error":"The jscode not found."}', $response->getContent());
    }

    public function testAuthenticate(): void
    {
        $sessionKey = $this->createMock(SessionKey::class);
        $sessionKey->expects(static::once())->method('extend')->willReturnSelf();
        $sessionKey->expects(static::once())
            ->method('send')
            ->with(['code' => 'jscode'])
            ->willReturn(['openid' => 'openid_value', 'session_key' => 'session_key'])
        ;

        $authenticator = new WechatMiniappAuthenticator($this->createConfiguration(), $sessionKey);
        $authenticator->setOptions(['code_parameter' => 'jscode', 'state_enabled' => false]);

        $passport = $authenticator->authenticate(Request::create('/login?jscode=jscode'));

        static::assertInstanceOf(SelfValidatingPassport::class, $passport);

        $badge = $passport->getBadge(UserBadge::class);
        static::assertInstanceOf(UserBadge::class, $badge);
        static::assertSame('openid_value', $badge->getUserIdentifier());
        static::assertSame(['openid' => 'openid_value', 'session_key' => 'session_key'], $badge->getAttributes());
    }

    public function testOnAuthenticationSuccessReturnsIdentifier(): void
    {
        $authenticator = new WechatMiniappAuthenticator($this->createConfiguration(), new SessionKey());
        $authenticator->eventDispatcher = new EventDispatcher();

        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn(new InMemoryUser('openid_value', null));

        $response = $authenticator->onAuthenticationSuccess(Request::create('/login'), $token, 'main');

        static::assertInstanceOf(JsonResponse::class, $response);
        static::assertSame(JsonResponse::HTTP_OK, $response->getStatusCode());
        static::assertSame('{"identifier":"openid_value"}', $response->getContent());
    }

    public function testOnAuthenticationFailureReturnsError(): void
    {
        $authenticator = new WechatMiniappAuthenticator($this->createConfiguration(), new SessionKey());
        $authenticator->eventDispatcher = new EventDispatcher();

        $response = $authenticator->onAuthenticationFailure(Request::create('/login'), new BadCredentialsException());

        static::assertInstanceOf(JsonResponse::class, $response);
        static::assertSame(JsonResponse::HTTP_UNAUTHORIZED, $response->getStatusCode());
        static::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
        static::assertSame('{"error":"Invalid credentials."}', $response->getContent());
    }

    private function createConfiguration(): Configuration
    {
        return new Configuration([
            'appid' => 'appid',
            'secret' => 'secret',
        ]);
    }
}
