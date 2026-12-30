<?php

/*
 * This file is part of Sulu.
 *
 * (c) Sulu GmbH
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Sulu\MateExtension\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Sulu keeps cache, profiler and logs per kernel context, where the Mate bridges do not look.
 *
 * This has to run at compile time: the bridges load after this extension and set their
 * parameters unconditionally. A value that differs from the bridge default comes from the
 * project's mate/config.php and is kept.
 *
 * @internal
 */
class KernelContextPass implements CompilerPassInterface
{
    private const CONTEXTS = ['admin', 'website'];

    /**
     * Parameter name => [bridge default, Sulu path with a placeholder for the context].
     */
    private const PARAMETERS = [
        'ai_mate_symfony.cache_dir' => ['%mate.root_dir%/var/cache', '%mate.root_dir%/var/cache/{context}'],
        'ai_mate_symfony.profiler_dir' => ['%mate.root_dir%/var/cache/dev/profiler', '%mate.root_dir%/var/cache/{context}/dev/profiler'],
        'ai_mate_monolog.log_dir' => ['%mate.root_dir%/var/log', '%mate.root_dir%/var/log/{context}'],
    ];

    public function process(ContainerBuilder $container): void
    {
        foreach (self::PARAMETERS as $name => [$default, $path]) {
            if (!$container->hasParameter($name) || $default !== $container->getParameter($name)) {
                continue;
            }

            $paths = [];
            foreach (self::CONTEXTS as $context) {
                $paths[$context] = str_replace('{context}', $context, $path);
            }

            $container->setParameter($name, $paths);
        }
    }
}
