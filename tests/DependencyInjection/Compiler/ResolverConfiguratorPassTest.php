<?php

declare(strict_types=1);

namespace Siganushka\ApiFactoryBundle\Tests\DependencyInjection\Compiler;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\ResolverConfigurator;
use Siganushka\ApiFactoryBundle\DependencyInjection\Compiler\ResolverConfiguratorPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ResolverConfiguratorPassTest extends TestCase
{
    public function testProcessWithoutResolverConfigurator(): void
    {
        $container = new ContainerBuilder();
        $container->register('acme.resolver')->addTag(ResolverConfiguratorPass::RESOLVER_TAG);

        (new ResolverConfiguratorPass())->process($container);

        static::assertNull($container->getDefinition('acme.resolver')->getConfigurator());
    }

    public function testProcessConfiguresTaggedResolvers(): void
    {
        $container = new ContainerBuilder();

        $resolverConfigurator = $container->register(ResolverConfigurator::class);
        $container->register('acme.resolver')->addTag(ResolverConfiguratorPass::RESOLVER_TAG);
        $container->register('acme.unrelated');

        (new ResolverConfiguratorPass())->process($container);

        static::assertSame(
            [$resolverConfigurator, 'configure'],
            $container->getDefinition('acme.resolver')->getConfigurator()
        );

        static::assertNull($container->getDefinition('acme.unrelated')->getConfigurator());
    }
}
