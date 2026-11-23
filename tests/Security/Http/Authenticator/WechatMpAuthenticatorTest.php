<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Security\Http\Authenticator;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\Wechat\Configuration;
use Siganushka\ApiFactory\Wechat\OAuth\Client;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\WechatMpAuthenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;

final class WechatMpAuthenticatorTest extends TestCase
{
    public function testStartRedirectsToAuthorizeUrl(): void
    {
        $authenticator = new WechatMpAuthenticator($this->createConfiguration(), new Client());
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame(
            'https://open.weixin.qq.com/connect/oauth2/authorize?appid=appid&redirect_uri=http%3A%2F%2Flocalhost%2Flogin&response_type=code&scope=snsapi_base&state=csrf_token#wechat_redirect',
            $response->getTargetUrl()
        );
    }

    public function testStartIncludesAuthorizeOptions(): void
    {
        $authenticator = new WechatMpAuthenticator($this->createConfiguration(), new Client());
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();
        $authenticator->setOptions(['scope' => 'snsapi_userinfo']);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame(
            'https://open.weixin.qq.com/connect/oauth2/authorize?appid=appid&redirect_uri=http%3A%2F%2Flocalhost%2Flogin&response_type=code&scope=snsapi_userinfo&state=csrf_token#wechat_redirect',
            $response->getTargetUrl()
        );
    }

    public function testAuthenticate(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(static::once())->method('extend')->willReturnSelf();
        $client->expects(static::once())
            ->method('getAccessToken')
            ->with(['code' => 'auth_code'])
            ->willReturn(['openid' => 'openid_value', 'access_token' => 'access_token'])
        ;

        $authenticator = new WechatMpAuthenticator($this->createConfiguration(), $client);
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();

        $passport = $authenticator->authenticate(Request::create('/login?code=auth_code&state=csrf_token'));

        static::assertInstanceOf(SelfValidatingPassport::class, $passport);

        $badge = $passport->getBadge(UserBadge::class);
        static::assertInstanceOf(UserBadge::class, $badge);
        static::assertSame('openid_value', $badge->getUserIdentifier());
        static::assertSame(['openid' => 'openid_value', 'access_token' => 'access_token'], $badge->getAttributes());
    }

    private function createCsrfTokenManager(): CsrfTokenManagerInterface
    {
        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('getToken')->willReturn(new CsrfToken(WechatMpAuthenticator::class, 'csrf_token'));
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        return $csrfTokenManager;
    }

    private function createConfiguration(): Configuration
    {
        return new Configuration([
            'appid' => 'appid',
            'secret' => 'secret',
        ]);
    }
}
