<?php

/*
 * This file is part of Sulu.
 *
 * (c) Sulu GmbH
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Sulu\MateExtension\Tests\DependencyInjection;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

class KernelContextPassTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideParameters(): iterable
    {
        yield 'container' => ['ai_mate_symfony.cache_dir', '/project/var/cache/admin', '/project/var/cache/website'];
        yield 'profiler' => ['ai_mate_symfony.profiler_dir', '/project/var/cache/admin/dev/profiler', '/project/var/cache/website/dev/profiler'];
        yield 'logs' => ['ai_mate_monolog.log_dir', '/project/var/log/admin', '/project/var/log/website'];
    }

    #[DataProvider('provideParameters')]
    public function testReplacesTheBridgeDefault(string $parameter, string $admin, string $website): void
    {
        $container = $this->loadInMateOrder();
        $container->register('consumer', \ArrayObject::class)
            ->addArgument('%'.$parameter.'%')
            ->setPublic(true);
        $container->compile();

        $consumer = $container->get('consumer');
        $this->assertInstanceOf(\ArrayObject::class, $consumer);
        $this->assertSame(['admin' => $admin, 'website' => $website], $consumer->getArrayCopy());
    }

    #[DataProvider('provideParameters')]
    public function testKeepsTheProjectValue(string $parameter): void
    {
        $container = $this->loadInMateOrder();
        $container->setParameter($parameter, '/custom');
        $container->compile();

        $this->assertSame('/custom', $container->getParameter($parameter));
    }

    public function testIgnoresMissingBridges(): void
    {
        $container = new ContainerBuilder();
        $this->load($container, \dirname(__DIR__, 2).'/config');
        $container->compile();

        $this->assertFalse($container->hasParameter('ai_mate_symfony.cache_dir'));
        $this->assertFalse($container->hasParameter('ai_mate_monolog.log_dir'));
    }

    /**
     * Mate loads this extension before the symfony/* bridges.
     */
    private function loadInMateOrder(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('mate.root_dir', '/project');

        $this->load($container, \dirname(__DIR__, 2).'/config');
        $this->load($container, __DIR__.'/../Fixtures/Bridges');

        return $container;
    }

    private function load(ContainerBuilder $container, string $directory): void
    {
        (new PhpFileLoader($container, new FileLocator($directory)))->load('config.php');
    }
}
