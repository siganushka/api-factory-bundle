<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Fixtures;

use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\ApiFactoryAuthenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class TestAuthenticator extends ApiFactoryAuthenticator
{
    public ?string $lastCode = null;

    public string $userIdentifier = 'test_user';

    public array $userAttributes = ['id' => 'test_user'];

    public ?\Throwable $exception = null;

    protected function createEntryPointResponse(string $redirectUri): Response
    {
        return new RedirectResponse($redirectUri);
    }

    protected function createUserAttributes(string $code): array
    {
        $this->lastCode = $code;

        if (null !== $this->exception) {
            throw $this->exception;
        }

        return [$this->userIdentifier, $this->userAttributes];
    }
}
