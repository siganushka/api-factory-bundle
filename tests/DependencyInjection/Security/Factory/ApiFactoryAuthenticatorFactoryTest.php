<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\DependencyInjection\Security\Factory;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\DependencyInjection\Security\Factory\ApiFactoryAuthenticatorFactory;
use Siganushka\ApiFactoryBundle\Security\Core\User\NullUserPersister;
use Siganushka\ApiFactoryBundle\Security\Core\User\UserPersisterInterface;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestAuthenticator;
use Siganushka\ApiFactoryBundle\Tests\Fixtures\TestUserPersister;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class ApiFactoryAuthenticatorFactoryTest extends TestCase
{
    public function testGetPriority(): void
    {
        static::assertSame(-50, $this->createFactory()->getPriority());
    }

    public function testAddConfigurationDefaults(): void
    {
        $treeBuilder = $this->createTreeBuilder();

        /** @var array<string, mixed> $config */
        $config = (new Processor())->process($treeBuilder->buildTree(), []);

        static::assertSame(NullUserPersister::class, $config['user_persister']);
        static::assertNull($config['configuration']);
        static::assertSame('/login/acme', $config['check_path']);
        static::assertSame('/', $config['success_path']);
        static::assertSame('/', $config['failure_path']);
        static::assertSame('auth_code', $config['code_parameter']);
        static::assertSame('state', $config['state_parameter']);
        static::assertFalse($config['state_enabled']);
        static::assertTrue($config['flag']);
        static::assertSame('label', $config['label']);
    }

    public function testAddConfigurationAcceptsUserPersister(): void
    {
        $treeBuilder = $this->createTreeBuilder();

        /** @var array<string, mixed> $config */
        $config = (new Processor())->process($treeBuilder->buildTree(), [
            ['user_persister' => TestUserPersister::class],
        ]);

        static::assertSame(TestUserPersister::class, $config['user_persister']);
    }

    public function testAddConfigurationRejectsInvalidUserPersister(): void
    {
        $treeBuilder = $this->createTreeBuilder();

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The value must be instanceof '.UserPersisterInterface::class.', "stdClass" given.');

        (new Processor())->process($treeBuilder->buildTree(), [
            ['user_persister' => \stdClass::class],
        ]);
    }

    public function testCreateAuthenticator(): void
    {
        $container = new ContainerBuilder();

        $id = $this->createFactory()->createAuthenticator($container, 'main', [
            'user_persister' => TestUserPersister::class,
            'configuration' => null,
            'check_path' => '/login/acme',
            'success_path' => '/home',
            'failure_path' => '/error',
            'code_parameter' => 'auth_code',
            'state_parameter' => 'auth_state',
            'state_enabled' => false,
            'flag' => true,
            'label' => 'label',
            'unknown' => 'ignored',
        ], 'app.user_provider');

        static::assertSame('security.authenticator.acme.main', $id);

        $definition = $container->getDefinition($id);
        static::assertInstanceOf(ChildDefinition::class, $definition);
        static::assertSame(TestAuthenticator::class, $definition->getParent());
        static::assertArrayNotHasKey('$configuration', $definition->getArguments());

        static::assertEquals([
            ['setUserProvider', [new Reference('app.user_provider')]],
            ['setUserPersister', [new Reference(TestUserPersister::class)]],
            ['setOptions', [[
                'check_path' => '/login/acme',
                'success_path' => '/home',
                'failure_path' => '/error',
                'code_parameter' => 'auth_code',
                'state_parameter' => 'auth_state',
                'state_enabled' => false,
                'flag' => true,
                'label' => 'label',
            ]]],
        ], $definition->getMethodCalls());
    }

    public function testCreateAuthenticatorWithConfiguration(): void
    {
        $container = new ContainerBuilder();

        $id = $this->createFactory()->createAuthenticator($container, 'main', [
            'user_persister' => NullUserPersister::class,
            'configuration' => 'app.acme_configuration',
            'check_path' => '/login/acme',
            'success_path' => '/',
            'failure_path' => '/',
            'code_parameter' => 'auth_code',
            'state_parameter' => 'state',
            'state_enabled' => false,
            'flag' => true,
            'label' => 'label',
        ], 'app.user_provider');

        static::assertIsString($id);

        $definition = $container->getDefinition($id);
        static::assertInstanceOf(ChildDefinition::class, $definition);
        static::assertEquals(new Reference('app.acme_configuration'), $definition->getArgument('$configuration'));
    }

    private function createFactory(): ApiFactoryAuthenticatorFactory
    {
        return new class(TestAuthenticator::class, ['check_path' => '/login/acme', 'code_parameter' => 'auth_code', 'state_enabled' => false, 'flag' => true, 'label' => 'label']) extends ApiFactoryAuthenticatorFactory {
            public function getKey(): string
            {
                return 'acme';
            }
        };
    }

    private function createTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('api_factory');
        $this->createFactory()->addConfiguration($treeBuilder->getRootNode());

        return $treeBuilder;
    }
}
