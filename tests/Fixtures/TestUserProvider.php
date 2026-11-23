<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Fixtures;

use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<UserInterface>
 */
class TestUserProvider implements UserProviderInterface
{
    public ?string $userIdentifier = null;

    public int $argumentCount = 0;

    public ?UserNotFoundException $exception = null;

    public ?UserInterface $user = null;

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $this->userIdentifier = $identifier;
        $this->argumentCount = \func_num_args();

        if (null !== $this->exception) {
            throw $this->exception;
        }

        return $this->user ?? new InMemoryUser($identifier, null);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return InMemoryUser::class === $class;
    }
}
