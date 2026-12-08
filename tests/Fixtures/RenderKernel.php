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

namespace Austral\GraphicItemsBundle\Tests\Fixtures;

use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\AdminBundle\Security\ModuleAccess;
use Austral\DesignBundle\AustralDesignBundle;
use Austral\EntityBundle\AustralEntityBundle;
use Austral\GraphicItemsBundle\AustralGraphicItemsBundle;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPickerAdmin;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\ToolsBundle\AustralToolsBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Psr\Log\LogLevel;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpKernel\Log\Logger;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * A kernel of the rendering of the pictos: the components of the bundle with Austral:Picto of design-bundle, the
 * pictos of tests/Fixtures (the folder of the project of austral_design.picto, a library) and the routes of the
 * bundle. The selector Austral:GraphicItemPicker of the bridge of admin-bundle (config/bridge/admin.yaml) is added
 * with the services of admin-bundle that it uses: the module graphic-items-picker, its route and the roles of the
 * user (RoleChecker, empty by default). The files of the custom pictos are the ones of tests/Fixtures/uploads
 * (PictoFileMapping).
 */
final class RenderKernel extends Kernel implements CompilerPassInterface
{
  use MicroKernelTrait;

  /**
   * {@inheritDoc}
   */
  public function registerBundles(): iterable
  {
    yield new FrameworkBundle();
    yield new TwigBundle();
    yield new TwigComponentBundle();
    yield new DoctrineBundle();
    yield new AustralToolsBundle();
    yield new AustralEntityBundle();
    yield new AustralDesignBundle();
    yield new AustralGraphicItemsBundle();
  }

  /**
   * {@inheritDoc}
   */
  public function getProjectDir(): string
  {
    return \dirname(__DIR__, 2);
  }

  /**
   * {@inheritDoc}
   */
  public function getCacheDir(): string
  {
    return sys_get_temp_dir().'/austral-graphic-items-tests/cache';
  }

  /**
   * {@inheritDoc}
   */
  public function getLogDir(): string
  {
    return sys_get_temp_dir().'/austral-graphic-items-tests/logs';
  }

  /**
   * configureContainer
   *
   * @param ContainerBuilder $container
   * @param LoaderInterface  $loader
   *
   * @return void
   */
  protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
  {
    $loader->load(static function (ContainerBuilder $container): void {
      $container->loadFromExtension('framework', [
        'secret' => 'test',
        'test' => true,
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'php_errors' => ['log' => true],
        'translator' => ['default_path' => '%kernel.project_dir%/translations', 'fallbacks' => ['en']],
        'default_locale' => 'en',
        'router' => ['utf8' => true],
      ]);
      $container->loadFromExtension('twig', ['strict_variables' => true]);
      $container->loadFromExtension('twig_component', ['anonymous_template_directory' => 'components/']);
      $container->loadFromExtension('doctrine', [
        'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
        'orm' => [
          'mappings' => [
            'GraphicItems' => ['type' => 'attribute', 'dir' => __DIR__.'/Entity', 'prefix' => 'Austral\GraphicItemsBundle\Tests\Fixtures\Entity', 'is_bundle' => false],
          ],
        ],
      ]);
      $container->loadFromExtension('austral_design', ['picto' => ['paths' => [__DIR__.'/pictos/project']]]);
      $container->loadFromExtension('austral_graphic_items', [
        'extend_libraries_picto' => ['icons' => ['path' => 'tests/Fixtures/library']],
        'entities' => ['item' => Item::class, 'item_category' => ItemCategory::class],
      ]);

      // The critical errors only on the output of the tests
      $container->register('logger', Logger::class)->setArguments([LogLevel::CRITICAL, 'php://stderr']);

      // The services of admin-bundle used by the selector
      $container->register(RoleChecker::class, RoleChecker::class)->setPublic(true);
      $container->register(ModuleRegistry::class, ModuleRegistry::class)->setArguments([[
        GraphicItemPickerAdmin::MODULE_PATH => [
          'key' => GraphicItemPickerAdmin::MODULE_PATH,
          'path' => GraphicItemPickerAdmin::MODULE_PATH,
          'route' => GraphicItemPickerAdmin::MODULE_PATH,
          'admin' => GraphicItemPickerAdmin::class,
          'navigation' => ['enabled' => false],
          'actions' => ['index' => 'pictos'],
        ],
      ]]);
      $container->register(ModuleAccess::class, ModuleAccess::class)
        ->setArguments([new Reference(RoleChecker::class), new Reference(ModuleRegistry::class)]);
    });
    $loader->load(\dirname(__DIR__, 2).'/config/bridge/admin.yaml');
  }

  /**
   * process
   * The custom pictos read their files in tests/Fixtures/uploads, without entity-file-bundle.
   *
   * @param ContainerBuilder $container
   *
   * @return void
   */
  public function process(ContainerBuilder $container): void
  {
    $container->register(PictoFileMapping::class, PictoFileMapping::class);
    $container->getDefinition(CustomPictoSource::class)->setArgument('$mapping', new Reference(PictoFileMapping::class));
  }

  /**
   * configureRoutes
   *
   * @param RoutingConfigurator $routes
   *
   * @return void
   */
  protected function configureRoutes(RoutingConfigurator $routes): void
  {
    $routes->import(\dirname(__DIR__, 2).'/config/routes.yaml');
    // Route of the page module of the modal (austral_admin.module.<path>.list of admin-bundle)
    $routes->add('austral_admin.module.'.GraphicItemPickerAdmin::MODULE_PATH.'.list', '/admin/'.GraphicItemPickerAdmin::MODULE_PATH);
  }
}
