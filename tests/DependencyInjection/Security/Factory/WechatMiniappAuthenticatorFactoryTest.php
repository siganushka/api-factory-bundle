<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\DependencyInjection\Security\Factory;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\DependencyInjection\Security\Factory\WechatMiniappAuthenticatorFactory;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\WechatMiniappAuthenticator;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class WechatMiniappAuthenticatorFactoryTest extends TestCase
{
    public function testGetKey(): void
    {
        static::assertSame('wechat_miniapp', (new WechatMiniappAuthenticatorFactory())->getKey());
    }

    public function testCreateAuthenticator(): void
    {
        $factory = new WechatMiniappAuthenticatorFactory();

        $treeBuilder = new TreeBuilder('wechat_miniapp');
        $factory->addConfiguration($treeBuilder->getRootNode());

        /** @var array{user_persister: string, configuration: string|null, check_path: string, success_path: string, failure_path: string, code_parameter: string, state_parameter: string, state_enabled: bool, ...} $config */
        $config = (new Processor())->process($treeBuilder->buildTree(), []);

        $container = new ContainerBuilder();
        $id = $factory->createAuthenticator($container, 'main', $config, 'app.user_provider');

        static::assertSame('security.authenticator.wechat_miniapp.main', $id);

        $definition = $container->getDefinition($id);
        static::assertInstanceOf(ChildDefinition::class, $definition);
        static::assertSame(WechatMiniappAuthenticator::class, $definition->getParent());

        $options = $this->getOptions($definition);
        static::assertSame('/login/wechat/miniapp', $options['check_path']);
        static::assertSame('/', $options['success_path']);
        static::assertSame('/', $options['failure_path']);
        static::assertSame('jscode', $options['code_parameter']);
        static::assertSame('state', $options['state_parameter']);
        static::assertFalse($options['state_enabled']);
    }

    /**
     * @return array<string, mixed>
     */
    private function getOptions(ChildDefinition $definition): array
    {
        $calls = $definition->getMethodCalls();
        static::assertSame('setOptions', $calls[2][0]);

        $options = $calls[2][1][0];
        static::assertIsArray($options);

        return $options;
    }
}
