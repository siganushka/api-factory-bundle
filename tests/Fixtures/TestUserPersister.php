<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Fixtures;

use Siganushka\ApiFactoryBundle\Security\Core\User\UserPersisterInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @implements UserPersisterInterface<UserInterface>
 */
class TestUserPersister implements UserPersisterInterface
{
    /**
     * @var list<array{0: string, 1: array}>
     */
    public array $calls = [];

    public ?UserInterface $user = null;

    public function persist(string $userIdentifier, array $attributes): ?UserInterface
    {
        $this->calls[] = [$userIdentifier, $attributes];

        return $this->user;
    }
}
