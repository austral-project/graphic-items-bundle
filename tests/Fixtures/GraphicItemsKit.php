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

use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\EntityManager\ItemCategoryEntityManager;
use Austral\GraphicItemsBundle\EntityManager\ItemEntityManager;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Source\LibraryPictoSource;
use Austral\GraphicItemsBundle\Source\SimpleIconsSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\ToolsBundle\Services\Debug;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Gedmo\Sortable\SortableListener;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * The services of the bundle on the files of tests/Fixtures and on a SQLite database in memory (the entities of
 * tests/Fixtures/Entity, the interfaces resolved as by the prepend() of the extension).
 */
final class GraphicItemsKit
{
  /**
   * Folders of the parameter austral_design.picto: the folder of the project first, then the one of design-bundle.
   */
  public const array PICTO_FOLDERS = [__DIR__.'/pictos/project', __DIR__.'/pictos/design'];

  /**
   * Folder of a false package simple-icons/simple-icons.
   */
  public const string SIMPLE_ICONS = __DIR__.'/simple-icons';

  /**
   * Folder of the library "my-icons" of extend_libraries_picto.
   */
  public const string LIBRARY = __DIR__.'/library';

  /**
   * @var EntityManagerInterface
   */
  public readonly EntityManagerInterface $doctrine;

  /**
   * @var ItemEntityManager
   */
  public readonly ItemEntityManager $items;

  /**
   * @var ItemCategoryEntityManager
   */
  public readonly ItemCategoryEntityManager $categories;

  /**
   * @var CountingCache
   */
  public readonly CountingCache $cache;

  /**
   * @var PictoFileMapping
   */
  public readonly PictoFileMapping $mapping;

  /**
   * GraphicItemsKit constructor
   */
  public function __construct()
  {
    $config = new Configuration();
    $config->setMetadataDriverImpl(new AttributeDriver([__DIR__.'/Entity']));
    $config->enableNativeLazyObjects(true);

    $resolver = new ResolveTargetEntityListener();
    $resolver->addResolveTargetEntity(ItemInterface::class, Item::class, []);
    $resolver->addResolveTargetEntity(ItemCategoryInterface::class, ItemCategory::class, []);
    $eventManager = new EventManager();
    $eventManager->addEventListener([Events::loadClassMetadata, Events::onClassMetadataNotFound], $resolver);

    $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
    $this->doctrine = new EntityManager($connection, $config, $eventManager);
    new SchemaTool($this->doctrine)->createSchema($this->doctrine->getMetadataFactory()->getAllMetadata());

    $dispatcher = new EventDispatcher();
    $this->items = new ItemEntityManager($this->doctrine, $dispatcher, Item::class);
    $this->categories = new ItemCategoryEntityManager($this->doctrine, $dispatcher, ItemCategory::class);
    $this->cache = new CountingCache();
    $this->mapping = new PictoFileMapping();
  }

  /**
   * sortable
   * The positions of the categories are given by the listener of Gedmo, as in an application (tools-bundle).
   *
   * @return void
   */
  public function sortable(): void
  {
    $this->doctrine->getEventManager()->addEventSubscriber(new SortableListener());
  }

  /**
   * australPictoSource
   *
   * @param list<string> $folders
   *
   * @return AustralPictoSource
   */
  public function australPictoSource(array $folders = self::PICTO_FOLDERS): AustralPictoSource
  {
    return new AustralPictoSource(['path' => $folders, 'formats' => ['svg'], 'default' => 'austral-picto/cog'], $this->cache);
  }

  /**
   * simpleIconsSource
   *
   * @return SimpleIconsSource
   */
  public function simpleIconsSource(): SimpleIconsSource
  {
    return new SimpleIconsSource(self::SIMPLE_ICONS, $this->cache);
  }

  /**
   * librarySource
   *
   * @param string $name
   * @param string $path
   *
   * @return LibraryPictoSource
   */
  public function librarySource(string $name = 'my-icons', string $path = self::LIBRARY): LibraryPictoSource
  {
    return new LibraryPictoSource($name, $path, $this->cache);
  }

  /**
   * customSource
   *
   * @return CustomPictoSource
   */
  public function customSource(): CustomPictoSource
  {
    return new CustomPictoSource($this->items, $this->mapping);
  }

  /**
   * management
   * The sources in the order of their priorities (tag austral.graphic_items.picto_source), the sprite in the cache
   * of the kit.
   *
   * @return GraphicItemManagement
   */
  public function management(): GraphicItemManagement
  {
    return new GraphicItemManagement(
      [$this->australPictoSource(), $this->simpleIconsSource(), $this->librarySource()],
      $this->customSource(),
      new Debug(),
      $this->cache
    );
  }

  /**
   * svgSanitizer
   * The cleaning of the SVG of the custom pictos, on the cache of the kit.
   *
   * @return SvgSanitizer
   */
  public function svgSanitizer(): SvgSanitizer
  {
    return new SvgSanitizer($this->cache);
  }

  /**
   * category
   *
   * @param string $name
   * @param int    $position
   *
   * @return ItemCategory
   */
  public function category(string $name, int $position): ItemCategory
  {
    $category = new ItemCategory();
    $category->setName($name)->setKeyname($name);
    $category->setPosition($position);
    $this->doctrine->persist($category);

    return $category;
  }

  /**
   * item
   *
   * @param string            $name
   * @param string|null       $keyname
   * @param string|null       $picto    name of a file of tests/Fixtures/uploads/picto
   * @param ItemCategory|null $category
   *
   * @return Item
   */
  public function item(string $name, ?string $keyname, ?string $picto, ?ItemCategory $category = null): Item
  {
    $item = new Item();
    $item->setName($name)->setKeyname($keyname)->setPicto($picto);
    $category?->addItem($item);
    $this->doctrine->persist($item);

    return $item;
  }

  /**
   * save
   * Writes the entities and empties the unit of work: the next reads come from the database.
   *
   * @return void
   */
  public function save(): void
  {
    $this->doctrine->flush();
    $this->doctrine->clear();
  }
}
