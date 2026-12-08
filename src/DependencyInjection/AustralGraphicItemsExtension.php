<?php

/*
 * This file is part of the Austral GraphicItems Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\GraphicItemsBundle\DependencyInjection;

use Austral\AdminBundle\DependencyInjection\AdminModulesPrepender;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\Source\LibraryPictoSource;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Austral GraphicItems Extension.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralGraphicItemsExtension extends Extension implements PrependExtensionInterface
{
  /**
   * Tag of the sources of files listed by GraphicItemManagement (austral-picto, simple-icons, the libraries).
   */
  public const string TAG_PICTO_SOURCE = 'austral.graphic_items.picto_source';

  /**
   * Priority of the sources of the libraries: after austral-picto (300) and simple-icons (200).
   */
  public const int LIBRARY_PRIORITY = 100;

  /**
   * {@inheritDoc}
   */
  public function prepend(ContainerBuilder $container): void
  {
    // The modules of the admin and the interfaces of the associations are added before the configuration of the
    // application.
    // Bridge: the modules of the graphic items in admin-bundle, when it is enabled.
    if (class_exists(AdminModulesPrepender::class))
    {
      AdminModulesPrepender::prepend($container, __DIR__.'/../Bridge/Admin/austral_admin.yaml');
    }
    if (!$container->hasExtension('doctrine'))
    {
      return;
    }
    $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig($this->getAlias()));
    $container->prependExtensionConfig('doctrine', [
      'orm' => [
        'resolve_target_entities' => [
          ItemInterface::class => $config['entities']['item'],
          ItemCategoryInterface::class => $config['entities']['item_category'],
        ],
      ],
    ]);
  }

  /**
   * load
   *
   * @param array<array-key, mixed> $configs
   * @param ContainerBuilder        $container
   *
   * @return void
   */
  public function load(array $configs, ContainerBuilder $container): void
  {
    $config = $this->processConfiguration(new Configuration(), $configs);
    $container->setParameter('austral.entity.graphic_items.item.class', $config['entities']['item']);
    $container->setParameter('austral.entity.graphic_items.item_category.class', $config['entities']['item_category']);
    $container->setParameter('austral_graphic_items.extend_libraries_picto', $config['extend_libraries_picto']);

    $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'));
    $loader->load('services.yaml');
    // Rule of the uploads of the custom pictos, merged by entity-file-bundle (EntityFileCompiler)
    $loader->load('austral_entity_file.yaml');
    if (self::isBundleEnabled($container, 'AustralAdminBundle'))
    {
      $loader->load('bridge/admin.yaml');
    }

    $this->registerLibraries($container, $config['extend_libraries_picto']);
  }

  /**
   * registerLibraries
   * One source by library of austral_graphic_items.extend_libraries_picto, tagged as the sources of the bundle.
   *
   * @param ContainerBuilder                   $container
   * @param array<string, array{path: string}> $libraries
   *
   * @return void
   */
  private function registerLibraries(ContainerBuilder $container, array $libraries): void
  {
    foreach ($libraries as $name => $library)
    {
      $container->setDefinition("austral.graphic_items.library.{$name}", new Definition(LibraryPictoSource::class)
        ->setArguments([
          '$name' => $name,
          '$path' => '%kernel.project_dir%/'.ltrim($library['path'], '/'),
          '$cache' => new Reference('cache.system'),
        ])
        ->addTag(self::TAG_PICTO_SOURCE, ['priority' => self::LIBRARY_PRIORITY])
        ->addTag('kernel.reset', ['method' => 'reset']));
    }
  }

  /**
   * isBundleEnabled
   *
   * @param ContainerBuilder $container
   * @param string           $name      name of the bundle in kernel.bundles
   *
   * @return bool
   */
  private static function isBundleEnabled(ContainerBuilder $container, string $name): bool
  {
    $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];

    return \is_array($bundles) && isset($bundles[$name]);
  }

  /**
   * {@inheritDoc}
   */
  public function getNamespace(): string
  {
    return 'https://austral.dev/schema/dic/austral_graphic_items';
  }
}
