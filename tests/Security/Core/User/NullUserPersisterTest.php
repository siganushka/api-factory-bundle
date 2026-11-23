<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\Security\Core\User;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\Security\Core\User\NullUserPersister;
use Siganushka\ApiFactoryBundle\Security\Core\User\UserPersisterInterface;

final class NullUserPersisterTest extends TestCase
{
    public function testPersist(): void
    {
        $persister = new NullUserPersister();

        static::assertInstanceOf(UserPersisterInterface::class, $persister);
        static::assertNull($persister->persist('test_user', ['id' => 'test_user']));
    }
}
