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

namespace Austral\GraphicItemsBundle\Tests\DependencyInjection;

use Austral\AdminBundle\DependencyInjection\AustralAdminExtension;
use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\AdminBundle\Security\ModuleAccess;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\GraphicItemsBundle\AustralGraphicItemsBundle;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPicker;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPickerAdmin;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemAdmin;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemCategoryAdmin;
use Austral\GraphicItemsBundle\Controller\GraphicItemsController;
use Austral\GraphicItemsBundle\DependencyInjection\AustralGraphicItemsExtension;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\EntityManager\ItemCategoryEntityManager;
use Austral\GraphicItemsBundle\EntityManager\ItemEntityManager;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;
use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Source\LibraryPictoSource;
use Austral\GraphicItemsBundle\Source\SimpleIconsSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\DoctrineExtensionStub;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\RoleChecker;
use Austral\GraphicItemsBundle\Twig\Components\GraphicItem\GraphicItem;
use Austral\ToolsBundle\Services\Debug;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Twig\Environment;

/**
 * The services are defined explicitly: a missing or misnamed argument only shows up when the container is compiled
 * or the service is created. This test loads the extension, compiles the container and creates every service of the
 * bundle, with and without the bridge of admin-bundle.
 */
final class ContainerTest extends TestCase
{
  private const string ADMIN_BUNDLE = 'Austral\\AdminBundle\\AustralAdminBundle';

  /**
   * Services of the application and of the other bundles, set after the compilation.
   */
  private const array EXTERNAL_SERVICES = [
    'austral.entity.mapping' => Mapping::class,
    'doctrine.orm.entity_manager' => EntityManagerInterface::class,
    'router' => UrlGeneratorInterface::class,
    ComponentRendererInterface::class => ComponentRendererInterface::class,
  ];

  /**
   * Services of admin-bundle used by the bridge, set after the compilation.
   */
  private const array ADMIN_SERVICES = [
    'twig' => Environment::class,
    ModuleRegistry::class => ModuleRegistry::class,
    ModuleAccess::class => ModuleAccess::class,
    'security.authorization_checker' => AuthorizationCheckerInterface::class,
  ];

  /**
   * Public aliases: the supported way to get a service from the container.
   */
  private const array PUBLIC_ALIASES = [
    'austral.entity_manager.graphic_items.item' => ItemEntityManager::class,
    'austral.entity_manager.graphic_items.item_category' => ItemCategoryEntityManager::class,
    'austral.graphic_items.management' => GraphicItemManagement::class,
    'austral.graphic_items.renderer' => GraphicItemRenderer::class,
  ];

  /**
   * The libraries of extend_libraries_picto of the tests (a name without "-": see ConfigurationTest).
   */
  private const array LIBRARIES = [['extend_libraries_picto' => ['icons' => ['path' => 'tests/Fixtures/library']]]];

  /**
   * @return iterable<string, array{class-string, bool}>
   */
  public static function serviceIds(): iterable
  {
    foreach ([false, true] as $withAdmin)
    {
      foreach (self::bundleServices($withAdmin) as $class)
      {
        yield ($withAdmin ? 'with admin: ' : '').$class => [$class, $withAdmin];
      }
    }
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('serviceIds')]
  public function testEveryServiceCanBeCreated(string $class, bool $withAdmin): void
  {
    self::assertInstanceOf($class, $this->compiledContainer(withAdmin: $withAdmin)->get($class));
  }

  public function testTheBundleDefinesNoOtherService(): void
  {
    foreach ([false, true] as $withAdmin)
    {
      $ids = [];
      foreach (self::loadExtension(withAdmin: $withAdmin)->getDefinitions() as $id => $definition)
      {
        if (str_starts_with($id, 'Austral\\GraphicItemsBundle\\'))
        {
          $ids[] = $id;
        }
      }
      sort($ids);

      $expected = self::bundleServices($withAdmin);
      sort($expected);

      self::assertSame($expected, $ids);
    }
  }

  public function testTheAdminBridgeIsLoadedOnlyWithAdminBundle(): void
  {
    $withoutAdmin = self::loadExtension();
    $withAdmin = self::loadExtension(withAdmin: true);

    foreach ([ItemAdmin::class, ItemCategoryAdmin::class, GraphicItemPickerAdmin::class] as $class)
    {
      self::assertFalse($withoutAdmin->hasDefinition($class));
      self::assertTrue($withAdmin->getDefinition($class)->hasTag('austral.admin'), $class);
    }
    self::assertFalse($withoutAdmin->hasDefinition(GraphicItemPicker::class), 'The selector needs the modules of admin-bundle.');
    self::assertTrue($withAdmin->hasDefinition(GraphicItemPicker::class));
    // The key of an item and of a category is shown to a root user only (fieldset devConfig)
    foreach ([ItemAdmin::class, ItemCategoryAdmin::class] as $class)
    {
      self::assertSame('security.authorization_checker', (string) $withAdmin->getDefinition($class)->getArgument('$authorizationChecker'), $class);
    }
  }

  /**
   * testTheSelectorUsesTheRightsOfTheModulesOfAdminBundle
   *
   * @return void
   */
  public function testTheSelectorUsesTheRightsOfTheModulesOfAdminBundle(): void
  {
    $definition = self::loadExtension(withAdmin: true)->getDefinition(GraphicItemPicker::class);

    self::assertSame('router', (string) $definition->getArgument('$urlGenerator'));
    self::assertSame(ModuleRegistry::class, (string) $definition->getArgument('$moduleRegistry'));
    self::assertSame(ModuleAccess::class, (string) $definition->getArgument('$moduleAccess'));
  }

  /**
   * testTheSanitizerOfTheSvgUsesCacheSystem
   *
   * @return void
   */
  public function testTheSanitizerOfTheSvgUsesCacheSystem(): void
  {
    $container = self::loadExtension();

    self::assertSame('cache.system', (string) $container->getDefinition(SvgSanitizer::class)->getArgument('$cache'));
    self::assertSame(SvgSanitizer::class, (string) $container->getDefinition(GraphicItem::class)->getArgument('$svgSanitizer'));
  }

  /**
   * testTheSpriteIsKeptInCacheSystem
   *
   * @return void
   */
  public function testTheSpriteIsKeptInCacheSystem(): void
  {
    self::assertSame('cache.system', (string) self::loadExtension()->getDefinition(GraphicItemManagement::class)->getArgument('$cache'));
  }

  public function testTheModulesAreAddedToTheAdmin(): void
  {
    $container = new ContainerBuilder();
    new AustralGraphicItemsExtension()->prepend($container);
    self::assertSame([], $container->getExtensionConfig('austral_admin'), 'Without admin-bundle: nothing.');

    $container->registerExtension(new AustralAdminExtension());
    new AustralGraphicItemsExtension()->prepend($container);
    $modules = $container->getExtensionConfig('austral_admin')[0]['modules'] ?? null;
    self::assertIsArray($modules);

    // The routes, the names and the pictos (format folder) of the 3.1
    self::assertSame('config', $modules['config']['route']);
    self::assertSame('Configuration', $modules['config']['name']);
    self::assertSame('austral-picto/cog', $modules['config']['picto']);
    self::assertSame('graphic-item-category', $modules['config']['children']['item_category']['route']);
    self::assertSame(ItemCategoryAdmin::class, $modules['config']['children']['item_category']['class']);
    self::assertSame('austral.entity_manager.graphic_items.item_category', $modules['config']['children']['item_category']['entity_manager']);
    self::assertTrue($modules['config']['children']['item_category']['sortable']);
    self::assertSame('graphic-item', $modules['config']['children']['item']['route']);
    self::assertSame(ItemAdmin::class, $modules['config']['children']['item']['class']);
    self::assertSame('austral.entity_manager.graphic_items.item', $modules['config']['children']['item']['entity_manager']);

    // The page module of the modal of the selector
    $picker = $modules[GraphicItemPickerAdmin::MODULE_PATH] ?? null;
    self::assertIsArray($picker);
    self::assertSame(GraphicItemPickerAdmin::MODULE_PATH, $picker['route']);
    self::assertSame(GraphicItemPickerAdmin::class, $picker['class']);
    self::assertFalse($picker['navigation']['enabled']);
    self::assertSame(['index' => 'pictos'], $picker['actions']);
  }

  public function testTheInterfacesOfTheAssociationsAreResolvedToTheEntitiesOfTheApplication(): void
  {
    $container = new ContainerBuilder();
    new AustralGraphicItemsExtension()->prepend($container);
    self::assertSame([], $container->getExtensionConfig('doctrine'), 'Without DoctrineBundle: nothing.');

    $container->registerExtension(new DoctrineExtensionStub());
    new AustralGraphicItemsExtension()->prepend($container);
    self::assertSame([[
      'orm' => ['resolve_target_entities' => [
        ItemInterface::class => 'App\Entity\Austral\GraphicItemsBundle\Item',
        ItemCategoryInterface::class => 'App\Entity\Austral\GraphicItemsBundle\ItemCategory',
      ]],
    ]], $container->getExtensionConfig('doctrine'));

    $configured = new ContainerBuilder();
    $configured->registerExtension(new DoctrineExtensionStub());
    $configured->registerExtension($extension = new AustralGraphicItemsExtension());
    $configured->loadFromExtension('austral_graphic_items', ['entities' => ['item' => Item::class, 'item_category' => ItemCategory::class]]);
    $extension->prepend($configured);
    self::assertSame(
      [ItemInterface::class => Item::class, ItemCategoryInterface::class => ItemCategory::class],
      $configured->getExtensionConfig('doctrine')[0]['orm']['resolve_target_entities']
    );
  }

  public function testTheParameters(): void
  {
    $container = self::loadExtension(self::LIBRARIES);

    self::assertSame('App\Entity\Austral\GraphicItemsBundle\Item', self::loadExtension()->getParameter('austral.entity.graphic_items.item.class'));
    self::assertSame(Item::class, $container->getParameter('austral.entity.graphic_items.item.class'));
    self::assertSame(ItemCategory::class, $container->getParameter('austral.entity.graphic_items.item_category.class'));
    self::assertSame(['icons' => ['path' => 'tests/Fixtures/library']], $container->getParameter('austral_graphic_items.extend_libraries_picto'));
  }

  public function testTheRuleOfTheUploadsOfTheCustomPictos(): void
  {
    $uploads = self::loadExtension()->getParameter('austral_entity_file.uploads.graphic_items_bundle');

    self::assertIsArray($uploads);
    self::assertSame('100M', $uploads['graphic_items_picto']['size']['max']);
    self::assertSame(['image/jpg', 'image/jpeg', 'image/png', 'image/gif', 'image/svg', 'image/svg+xml'], $uploads['graphic_items_picto']['mimeTypes']);
  }

  public function testTheSourcesAreTaggedByPriority(): void
  {
    $container = self::loadExtension(self::LIBRARIES);

    self::assertSame([['priority' => 300]], $container->getDefinition(AustralPictoSource::class)->getTag(AustralGraphicItemsExtension::TAG_PICTO_SOURCE));
    self::assertSame([['priority' => 200]], $container->getDefinition(SimpleIconsSource::class)->getTag(AustralGraphicItemsExtension::TAG_PICTO_SOURCE));
    self::assertFalse($container->getDefinition(CustomPictoSource::class)->hasTag(AustralGraphicItemsExtension::TAG_PICTO_SOURCE), 'The custom pictos are given apart.');

    $library = $container->getDefinition('austral.graphic_items.library.icons');
    self::assertSame(LibraryPictoSource::class, $library->getClass());
    self::assertSame([['priority' => 100]], $library->getTag(AustralGraphicItemsExtension::TAG_PICTO_SOURCE));
    self::assertSame('icons', $library->getArgument('$name'));
    self::assertSame('%kernel.project_dir%/tests/Fixtures/library', $library->getArgument('$path'));
    self::assertSame('cache.system', (string) $library->getArgument('$cache'));
  }

  public function testTheSourcesOfFilesUseCacheSystem(): void
  {
    $container = self::loadExtension();

    self::assertSame('cache.system', (string) $container->getDefinition(AustralPictoSource::class)->getArgument('$cache'));
    self::assertSame('%austral_design.picto%', $container->getDefinition(AustralPictoSource::class)->getArgument('$pictoParameters'));
    self::assertSame('cache.system', (string) $container->getDefinition(SimpleIconsSource::class)->getArgument('$cache'));
    self::assertSame('%kernel.project_dir%/vendor/simple-icons/simple-icons', $container->getDefinition(SimpleIconsSource::class)->getArgument('$path'));
  }

  public function testTheManagementHasEverySourceInTheOrderOfTheirPriority(): void
  {
    $management = $this->compiledContainer(self::LIBRARIES)->get(GraphicItemManagement::class);

    self::assertInstanceOf(GraphicItemManagement::class, $management);
    self::assertSame(['austral-picto', 'simple-icons', 'icons', 'custom'], array_keys($management->getSources()));
    self::assertNotNull($management->getPicto('austral-picto/cog'));
    self::assertNotNull($management->getPicto('simple-icons/github'), 'The package installed with the bundle.');
    self::assertNotNull($management->getPicto('icons/star'));
  }

  public function testTheStateIsResetBetweenTwoRequests(): void
  {
    $container = self::loadExtension(self::LIBRARIES);

    foreach ([AustralPictoSource::class, SimpleIconsSource::class, CustomPictoSource::class, 'austral.graphic_items.library.icons'] as $id)
    {
      self::assertSame([['method' => 'reset']], $container->getDefinition($id)->getTag('kernel.reset'), $id);
    }
  }

  public function testTheTwigComponents(): void
  {
    $container = self::loadExtension();
    $withAdmin = self::loadExtension(withAdmin: true);

    self::assertSame([[
      'key' => 'Austral:GraphicItem',
      'template' => '@AustralGraphicItems/components/graphic-item/graphic-item.html.twig',
      'expose_public_props' => true,
    ]], $container->getDefinition(GraphicItem::class)->getTag('twig.component'));
    self::assertSame([[
      'key' => 'Austral:GraphicItemPicker',
      'template' => '@AustralGraphicItems/components/graphic-item-picker/graphic-item-picker.html.twig',
      'expose_public_props' => true,
    ]], $withAdmin->getDefinition(GraphicItemPicker::class)->getTag('twig.component'));
    self::assertSame([], $container->findTaggedServiceIds('twig.extension'), 'graphic_item_render is removed in 4.0.');
    self::assertDirectoryDoesNotExist(__DIR__.'/../../src/Twig/Components/GraphicItemPicker', 'The selector is in the bridge of admin-bundle.');
  }

  public function testTheTemplatesOfTheTagsExist(): void
  {
    foreach (['components/graphic-item/graphic-item.html.twig', 'components/graphic-item-picker/graphic-item-picker.html.twig'] as $template)
    {
      self::assertFileExists(__DIR__.'/../../templates/'.$template);
    }
  }

  public function testTheController(): void
  {
    $definition = self::loadExtension()->getDefinition(GraphicItemsController::class);

    self::assertTrue($definition->isPublic(), 'Read by the controller resolver.');
    self::assertTrue($definition->hasTag('controller.service_arguments'));
  }

  public function testOnlyTheDocumentedAliasesArePublic(): void
  {
    $container = self::loadExtension(self::LIBRARIES, withAdmin: true);

    foreach ($container->getDefinitions() as $id => $definition)
    {
      if ((str_starts_with($id, 'Austral\\GraphicItemsBundle\\') || str_starts_with($id, 'austral.graphic_items.')) && GraphicItemsController::class !== $id)
      {
        self::assertFalse($definition->isPublic(), \sprintf('The service "%s" must be private.', $id));
      }
    }

    $aliases = [];
    foreach ($container->getAliases() as $id => $alias)
    {
      if (str_starts_with((string) $alias, 'Austral\\GraphicItemsBundle\\'))
      {
        self::assertTrue($alias->isPublic(), \sprintf('The alias "%s" must be public.', $id));
        $aliases[$id] = (string) $alias;
      }
    }
    ksort($aliases);

    self::assertSame(self::PUBLIC_ALIASES, $aliases);
  }

  public function testThePublicAliasesCanBeFetched(): void
  {
    $container = $this->compiledContainer(publicServices: false);

    foreach (self::PUBLIC_ALIASES as $alias => $class)
    {
      self::assertInstanceOf($class, $container->get($alias));
    }
  }

  public function testNoServiceReadsTheDiskOrTheDatabaseWhenItIsCreated(): void
  {
    $container = $this->compiledContainer(self::LIBRARIES);

    foreach (self::bundleServices(false) as $class)
    {
      $container->get($class);
    }
    $cache = $container->get('cache.system');
    self::assertInstanceOf(ArrayAdapter::class, $cache);
    self::assertSame([], $cache->getValues(), 'The lists of the sources are read at the first use.');
  }

  public function testTheXmlNamespace(): void
  {
    self::assertSame('https://austral.dev/schema/dic/austral_graphic_items', new AustralGraphicItemsExtension()->getNamespace());
  }

  public function testTheBundleHasTheModernStructure(): void
  {
    $bundle = new AustralGraphicItemsBundle();

    self::assertSame(realpath(__DIR__.'/../..'), realpath($bundle->getPath()));
    self::assertInstanceOf(AustralGraphicItemsExtension::class, $bundle->getContainerExtension());
  }

  /**
   * @return list<string>
   */
  private static function bundleServices(bool $withAdmin): array
  {
    $services = [
      AustralPictoSource::class,
      SimpleIconsSource::class,
      CustomPictoSource::class,
      SvgSanitizer::class,
      GraphicItemManagement::class,
      GraphicItemRenderer::class,
      GraphicItem::class,
      GraphicItemsController::class,
      ItemEntityManager::class,
      ItemCategoryEntityManager::class,
    ];
    if ($withAdmin)
    {
      $services[] = ItemCategoryAdmin::class;
      $services[] = ItemAdmin::class;
      $services[] = GraphicItemPickerAdmin::class;
      $services[] = GraphicItemPicker::class;
    }

    return $services;
  }

  /**
   * The services that the bundle needs from the application are added as minimal definitions.
   *
   * @param list<array<string, mixed>> $configs
   */
  private static function loadExtension(array $configs = [], bool $withAdmin = false): ContainerBuilder
  {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.bundles', $withAdmin ? ['AustralAdminBundle' => self::ADMIN_BUNDLE] : []);
    $container->setParameter('kernel.project_dir', \dirname(__DIR__, 2));
    // Parameter of design-bundle (Austral:Picto)
    $container->setParameter('austral_design.picto', ['path' => GraphicItemsKit::PICTO_FOLDERS, 'formats' => ['svg'], 'default' => 'austral-picto/cog']);
    $container->setDefinition('event_dispatcher', new Definition(EventDispatcher::class));
    $container->setDefinition('austral.tools.debug', new Definition(Debug::class));
    $container->setDefinition('cache.system', new Definition(ArrayAdapter::class)->setPublic(true));
    foreach (self::EXTERNAL_SERVICES as $id => $class)
    {
      $container->setDefinition($id, new Definition($class)->setSynthetic(true)->setPublic(true));
    }
    if ($withAdmin)
    {
      foreach (self::ADMIN_SERVICES as $id => $class)
      {
        $container->setDefinition($id, new Definition($class)->setSynthetic(true)->setPublic(true));
      }
    }

    new AustralGraphicItemsBundle()->build($container);
    $configs[] = ['entities' => $configs ? ['item' => Item::class, 'item_category' => ItemCategory::class] : []];
    new AustralGraphicItemsExtension()->load($configs, $container);

    return $container;
  }

  /**
   * @param list<array<string, mixed>> $configs
   */
  private function compiledContainer(array $configs = [], bool $withAdmin = false, bool $publicServices = true): ContainerBuilder
  {
    $container = self::loadExtension($configs, $withAdmin);
    if ($publicServices)
    {
      foreach ($container->getDefinitions() as $id => $definition)
      {
        if (str_starts_with($id, 'Austral\\'))
        {
          $definition->setPublic(true);
        }
      }
    }
    $container->compile();
    // Only stored by the services of the bundle: no real instance is needed
    $container->set('austral.entity.mapping', new \ReflectionClass(Mapping::class)->newInstanceWithoutConstructor());
    $container->set('doctrine.orm.entity_manager', $this->createStub(EntityManagerInterface::class));
    $container->set('router', $this->createStub(UrlGeneratorInterface::class));
    $container->set(ComponentRendererInterface::class, $this->createStub(ComponentRendererInterface::class));
    if ($withAdmin)
    {
      $container->set('twig', new \ReflectionClass(Environment::class)->newInstanceWithoutConstructor());
      $container->set(ModuleRegistry::class, $registry = new ModuleRegistry());
      $container->set(ModuleAccess::class, new ModuleAccess(new RoleChecker(), $registry));
      $container->set('security.authorization_checker', new RoleChecker());
    }

    return $container;
  }
}
