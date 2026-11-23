<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Fixtures;

use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @implements AttributesBasedUserProviderInterface<UserInterface>
 */
class TestAttributesUserProvider implements AttributesBasedUserProviderInterface
{
    public ?string $userIdentifier = null;

    public ?array $attributes = null;

    public int $argumentCount = 0;

    public function loadUserByIdentifier(string $identifier, array $attributes = []): UserInterface
    {
        $this->userIdentifier = $identifier;
        $this->attributes = $attributes;
        $this->argumentCount = \func_num_args();

        return new InMemoryUser($identifier, null);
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
