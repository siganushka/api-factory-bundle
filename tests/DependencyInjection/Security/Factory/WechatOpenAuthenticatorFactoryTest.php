<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\DependencyInjection\Security\Factory;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactoryBundle\DependencyInjection\Security\Factory\WechatOpenAuthenticatorFactory;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\WechatOpenAuthenticator;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class WechatOpenAuthenticatorFactoryTest extends TestCase
{
    public function testGetKey(): void
    {
        static::assertSame('wechat_open', (new WechatOpenAuthenticatorFactory())->getKey());
    }

    public function testCreateAuthenticator(): void
    {
        $factory = new WechatOpenAuthenticatorFactory();

        $treeBuilder = new TreeBuilder('wechat_open');
        $factory->addConfiguration($treeBuilder->getRootNode());

        /** @var array{user_persister: string, configuration: string|null, check_path: string, success_path: string, failure_path: string, code_parameter: string, state_parameter: string, state_enabled: bool, ...} $config */
        $config = (new Processor())->process($treeBuilder->buildTree(), []);

        $container = new ContainerBuilder();
        $id = $factory->createAuthenticator($container, 'main', $config, 'app.user_provider');

        static::assertSame('security.authenticator.wechat_open.main', $id);

        $definition = $container->getDefinition($id);
        static::assertInstanceOf(ChildDefinition::class, $definition);
        static::assertSame(WechatOpenAuthenticator::class, $definition->getParent());

        $options = $this->getOptions($definition);
        static::assertSame('/login/wechat/open', $options['check_path']);
        static::assertSame('/', $options['success_path']);
        static::assertSame('/', $options['failure_path']);
        static::assertSame('code', $options['code_parameter']);
        static::assertSame('state', $options['state_parameter']);
        static::assertTrue($options['state_enabled']);
        static::assertArrayNotHasKey('scope', $options);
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
