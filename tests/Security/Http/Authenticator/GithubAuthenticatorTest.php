<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Security\Http\Authenticator;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\Github\Configuration;
use Siganushka\ApiFactory\Github\OAuth\Client;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\GithubAuthenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;

final class GithubAuthenticatorTest extends TestCase
{
    public function testStartRedirectsToAuthorizeUrl(): void
    {
        $authenticator = new GithubAuthenticator($this->createConfiguration(), new Client());
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame(
            'https://github.com/login/oauth/authorize?client_id=client_id&redirect_uri=http%3A%2F%2Flocalhost%2Flogin&state=csrf_token',
            $response->getTargetUrl()
        );
    }

    public function testStartIncludesAuthorizeOptions(): void
    {
        $authenticator = new GithubAuthenticator($this->createConfiguration(), new Client());
        $authenticator->httpUtils = new HttpUtils();
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();
        $authenticator->setOptions(['scope' => 'read:user']);

        $response = $authenticator->start(Request::create('/'));

        static::assertInstanceOf(RedirectResponse::class, $response);
        static::assertSame(
            'https://github.com/login/oauth/authorize?client_id=client_id&redirect_uri=http%3A%2F%2Flocalhost%2Flogin&scope=read%3Auser&state=csrf_token',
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
            ->willReturn(['access_token' => 'access_token'])
        ;
        $client->expects(static::once())
            ->method('getUser')
            ->with(['access_token' => 'access_token'])
            ->willReturn(['login' => 'siganushka', 'id' => 1024])
        ;

        $authenticator = new GithubAuthenticator($this->createConfiguration(), $client);
        $authenticator->csrfTokenManager = $this->createCsrfTokenManager();

        $passport = $authenticator->authenticate(Request::create('/login?code=auth_code&state=csrf_token'));

        static::assertInstanceOf(SelfValidatingPassport::class, $passport);

        $badge = $passport->getBadge(UserBadge::class);
        static::assertInstanceOf(UserBadge::class, $badge);
        static::assertSame('siganushka', $badge->getUserIdentifier());
        static::assertSame(['login' => 'siganushka', 'id' => 1024], $badge->getAttributes());
    }

    private function createConfiguration(): Configuration
    {
        return new Configuration([
            'client_id' => 'client_id',
            'client_secret' => 'client_secret',
        ]);
    }

    private function createCsrfTokenManager(): CsrfTokenManagerInterface
    {
        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('getToken')->willReturn(new CsrfToken(GithubAuthenticator::class, 'csrf_token'));
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        return $csrfTokenManager;
    }
}
