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

use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Source\SimpleIconsSource;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Austral GraphicItems Configuration.
 *
 * austral_graphic_items:
 *   extend_libraries_picto:   libraries of SVG files of the project, by name: the pictos are named <name>/<file>
 *     my-icons:
 *       path: assets/my-icons  # folder of the SVG files, relative to the folder of the project
 *   entities:                 classes of the application (item, item_category)
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class Configuration implements ConfigurationInterface
{
  /**
   * Names used by the sources of the bundle: a library cannot have one of them.
   */
  public const array RESERVED_LIBRARIES = [AustralPictoSource::NAME, SimpleIconsSource::NAME, CustomPictoSource::NAME];

  /**
   * {@inheritDoc}
   */
  public function getConfigTreeBuilder(): TreeBuilder
  {
    $treeBuilder = new TreeBuilder('austral_graphic_items');
    $treeBuilder->getRootNode()
      ->addDefaultsIfNotSet()
      ->children()
        ->arrayNode('extend_libraries_picto')
          ->info('Libraries of SVG files of the project, by name: the pictos are named <name>/<file without .svg>')
          // The names are kept as written: "my-icons" stays "my-icons" (the names of the pictos are stored)
          ->normalizeKeys(false)
          ->validate()
            ->ifTrue(static fn (array $libraries): bool => !self::isValidLibraryNames($libraries))
            ->thenInvalid('The names of "austral_graphic_items.extend_libraries_picto" contain only letters, digits, "_" and "-", and are not "'.implode('", "', self::RESERVED_LIBRARIES).'": %s')
          ->end()
          ->arrayPrototype()
            ->children()
              ->scalarNode('path')->isRequired()->cannotBeEmpty()->info('Folder of the SVG files, relative to the folder of the project')->end()
            ->end()
          ->end()
        ->end()
        ->arrayNode('entities')
          ->addDefaultsIfNotSet()
          ->children()
            ->scalarNode('item')->cannotBeEmpty()->defaultValue('App\Entity\Austral\GraphicItemsBundle\Item')->end()
            ->scalarNode('item_category')->cannotBeEmpty()->defaultValue('App\Entity\Austral\GraphicItemsBundle\ItemCategory')->end()
          ->end()
        ->end()
      ->end();

    return $treeBuilder;
  }

  /**
   * isValidLibraryNames
   * The names of the libraries contain only letters, digits, "_" and "-", and are not a name of a source of the
   * bundle.
   *
   * @param array<array-key, mixed> $libraries the libraries by name
   *
   * @return bool
   */
  public static function isValidLibraryNames(array $libraries): bool
  {
    foreach (array_keys($libraries) as $name)
    {
      if (!\is_string($name) || 1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $name) || \in_array($name, self::RESERVED_LIBRARIES, true))
      {
        return false;
      }
    }

    return true;
  }
}
