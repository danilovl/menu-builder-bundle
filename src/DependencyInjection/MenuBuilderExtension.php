<?php declare(strict_types=1);

namespace Danilovl\MenuBuilderBundle\DependencyInjection;

use Danilovl\MenuBuilderBundle\Security\MenuItemVoter;
use InvalidArgumentException;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\{
    ContainerBuilder,
    Definition
};
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Extension\Extension;

class MenuBuilderExtension extends Extension
{
    public const string ALIAS = 'danilovl_menu_builder';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration;
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('danilovl_menu_builder.api.prefix', $config['api']['prefix']);

        $configDef = new Definition(MenuBuilderConfig::class, [
            $config['storage']['driver'],
            $config['storage']['redis_dsn'],
            $config['storage']['ttl'],
            $config['storage']['key_prefix'],
            $config['storage']['pool'],
            $config['soft_delete'],
            $config['api']['prefix'],
            $config['api']['public_cache_ttl'],
            $config['route_catalog']['preload_limit'],
            $config['render']['default_template'],
        ]);
        $configDef->setPublic(false);
        $container->setDefinition(MenuBuilderConfig::class, $configDef);

        $configDirectory = __DIR__ . '/../Resources/config';
        $fileLocator = new FileLocator($configDirectory);
        $loader = new YamlFileLoader($container, $fileLocator);
        $loader->load('services.yaml');
        $isSecurityBundleEnabled = self::isSecurityBundleEnabled($container);
        $hasVoter = $container->hasDefinition(MenuItemVoter::class);

        if (!$isSecurityBundleEnabled && $hasVoter) {
            $container->removeDefinition(MenuItemVoter::class);
        }

        $storageServiceId = match ($config['storage']['driver']) {
            'doctrine' => 'Danilovl\MenuBuilderBundle\Storage\DoctrineStorage',
            'cache' => 'Danilovl\MenuBuilderBundle\Storage\CacheStorage',
            'redis' => 'Danilovl\MenuBuilderBundle\Storage\RedisStorage',
            default => throw new InvalidArgumentException('Unsupported storage driver'),
        };

        $container
            ->setAlias('Danilovl\MenuBuilderBundle\Storage\StorageInterface', $storageServiceId)
            ->setPublic(false);
    }

    private static function isSecurityBundleEnabled(ContainerBuilder $container): bool
    {
        $hasKernelBundles = $container->hasParameter('kernel.bundles');
        if (!$hasKernelBundles) {
            return false;
        }

        $bundles = $container->getParameter('kernel.bundles');

        return is_array($bundles) && in_array(SecurityBundle::class, $bundles, true);
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }
}
