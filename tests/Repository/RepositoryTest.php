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

namespace Austral\GraphicItemsBundle\Tests\Repository;

use Austral\GraphicItemsBundle\Repository\ItemCategoryRepository;
use Austral\GraphicItemsBundle\Repository\ItemRepository;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Doctrine\ORM\PersistentCollection;
use PHPUnit\Framework\TestCase;

/**
 * The repositories and the entity managers on a SQLite database in memory.
 */
final class RepositoryTest extends TestCase
{
  private GraphicItemsKit $kit;

  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $brands = $this->kit->category('Brands', 2);
    $flags = $this->kit->category('Flags', 1);
    $this->kit->item('Logo', 'logo', 'logo.png', $brands);
    $this->kit->item('Badge', 'badge', 'badge.svg', $flags);
    $this->kit->item('Another', 'another', null, $brands);
    $this->kit->save();
  }

  public function testTheRepositories(): void
  {
    self::assertInstanceOf(ItemRepository::class, $this->kit->items->getRepository());
    self::assertInstanceOf(ItemCategoryRepository::class, $this->kit->categories->getRepository());
  }

  public function testAnItemByItsKeyname(): void
  {
    $item = $this->kit->items->retrieveByKeyname('logo');

    self::assertInstanceOf(Item::class, $item);
    self::assertSame('Logo', $item->getName());
    self::assertSame('logo.png', $item->getPicto());
    self::assertSame('Brands', $item->getCategory()?->getName());
    self::assertNull($this->kit->items->retrieveByKeyname('unknown'));
    self::assertSame($item, $this->kit->items->getRepository()?->retrieveByKeyname('logo'));
  }

  public function testTheClosureOfRetrieveByKeyname(): void
  {
    $item = $this->kit->items->retrieveByKeyname('logo', function ($queryBuilder): void {
      $queryBuilder->andWhere('root.name = :name')->setParameter('name', 'Other');
    });

    self::assertNull($item);
  }

  public function testACategoryByItsKeynameWithItsItems(): void
  {
    $category = $this->kit->categories->retrieveByKeyname('brands');

    self::assertInstanceOf(ItemCategory::class, $category);
    self::assertSame('Brands', $category->getName());
    self::assertEqualsCanonicalizing(['Another', 'Logo'], array_map(static fn ($item): ?string => $item->getName(), $category->getItems()->toArray()));
    self::assertNull($this->kit->categories->retrieveByKeyname('unknown'));
  }

  public function testTheCategoriesAreLoadedWithTheirItems(): void
  {
    $categories = array_values($this->kit->categories->selectAll('position', 'ASC'));

    self::assertSame(['Flags', 'Brands'], array_map(static fn ($category): ?string => $category instanceof ItemCategory ? $category->getName() : null, $categories));
    self::assertInstanceOf(ItemCategory::class, $categories[0]);
    $items = $categories[0]->getItems();
    self::assertInstanceOf(PersistentCollection::class, $items);
    self::assertTrue($items->isInitialized(), 'Loaded by the query of the categories.');
    self::assertCount(1, $categories[0]->getItems());

    $filtered = $this->kit->categories->selectAll('position', 'ASC', function ($queryBuilder): void {
      $queryBuilder->andWhere('root.name = :name')->setParameter('name', 'Brands');
    });
    self::assertCount(1, $filtered);
  }

  /**
   * testDeletingACategoryKeepsItsItems
   * Without the foreign keys of the database (SQLite), and the entity manager still used after it.
   *
   * @return void
   */
  public function testDeletingACategoryKeepsItsItems(): void
  {
    $category = $this->kit->categories->retrieveByKeyname('brands');
    self::assertInstanceOf(ItemCategory::class, $category);
    $this->kit->categories->delete($category);
    $this->kit->item('After', 'after', null);
    $this->kit->save();

    self::assertNull($this->kit->categories->retrieveByKeyname('brands'));
    foreach (['logo', 'another'] as $keyname)
    {
      $item = $this->kit->items->retrieveByKeyname($keyname);
      self::assertNotNull($item, $keyname);
      self::assertNull($item->getCategory());
    }
    self::assertSame('Flags', $this->kit->items->retrieveByKeyname('badge')?->getCategory()?->getName());
  }

  /**
   * testRemovingACategoryWithDoctrineKeepsItsItems
   *
   * @return void
   */
  public function testRemovingACategoryWithDoctrineKeepsItsItems(): void
  {
    $this->kit->doctrine->getConnection()->executeStatement('PRAGMA foreign_keys = ON');
    $category = $this->kit->categories->retrieveByKeyname('brands');
    self::assertNotNull($category);
    $this->kit->doctrine->remove($category);
    $this->kit->save();

    $item = $this->kit->items->retrieveByKeyname('logo');
    self::assertNotNull($item);
    self::assertNull($item->getCategory());
  }

  /**
   * testANewCategoryTakesTheLastPosition
   *
   * @return void
   */
  public function testANewCategoryTakesTheLastPosition(): void
  {
    $kit = new GraphicItemsKit();
    $kit->sortable();
    foreach (['First', 'Second', 'Third'] as $name)
    {
      $kit->doctrine->persist(new ItemCategory()->setName($name));
      $kit->doctrine->flush();
    }
    $kit->doctrine->clear();
    self::assertSame(['First', 'Second', 'Third'], $this->categoryNames($kit));

    $kit->doctrine->persist(new ItemCategory()->setName('Before')->setPosition(0));
    $kit->save();
    self::assertSame(['Before', 'First', 'Second', 'Third'], $this->categoryNames($kit), 'A position can still be chosen.');
  }

  /**
   * testACopyOfACategoryIsTheLastWithoutItems
   *
   * @return void
   */
  public function testACopyOfACategoryIsTheLastWithoutItems(): void
  {
    $flags = $this->kit->categories->retrieveByKeyname('flags');
    self::assertInstanceOf(ItemCategory::class, $flags);
    $copy = $this->kit->categories->duplicate($flags);

    self::assertInstanceOf(ItemCategory::class, $copy);
    self::assertSame(-1, $copy->getPosition(), 'The last position, given by SortablePosition.');
    self::assertCount(0, $copy->getItems());
    self::assertCount(1, $flags->getItems());
  }

  /**
   * testAFreeKeyname
   *
   * @return void
   */
  public function testAFreeKeyname(): void
  {
    self::assertTrue($this->kit->items->isKeynameUsed('logo'));
    self::assertFalse($this->kit->items->isKeynameUsed('unknown'));
    $logo = $this->kit->items->retrieveByKeyname('logo');
    self::assertInstanceOf(Item::class, $logo);
    self::assertFalse($this->kit->items->isKeynameUsed('logo', $logo->getId()), 'The item being edited is left out.');

    self::assertSame('unknown', $this->kit->items->freeKeyname('unknown'));
    self::assertSame('logo', $this->kit->items->freeKeyname('logo', $logo->getId()));
    self::assertSame('logo-2', $this->kit->items->freeKeyname('logo'));
    $this->kit->item('Logo', 'logo-2', null);
    $this->kit->item('Long', str_repeat('a', 255), null);
    $this->kit->save();
    self::assertSame('logo-3', $this->kit->items->freeKeyname('logo'));
    self::assertSame(str_repeat('a', 253).'-2', $this->kit->items->freeKeyname(str_repeat('a', 255)));
    self::assertSame('', $this->kit->items->freeKeyname(''));
  }

  /**
   * testACopyOfAnItemGetsAFreeKeyname
   *
   * @return void
   */
  public function testACopyOfAnItemGetsAFreeKeyname(): void
  {
    $logo = $this->kit->items->retrieveByKeyname('logo');
    self::assertInstanceOf(Item::class, $logo);
    $copy = $this->kit->items->duplicate($logo);

    self::assertInstanceOf(Item::class, $copy);
    self::assertSame('logo-2', $copy->getKeyname());
    self::assertSame('logo', $logo->getKeyname());
  }

  public function testDeletingACategoryKeepsItsItemsWithoutCategoryInTheDatabase(): void
  {
    $connection = $this->kit->doctrine->getConnection();
    $connection->executeStatement('PRAGMA foreign_keys = ON');
    $id = $connection->fetchOne("SELECT id FROM austral_graphic_items_item_category WHERE keyname = 'flags'");
    $connection->executeStatement('DELETE FROM austral_graphic_items_item_category WHERE id = ?', [$id]);

    self::assertNull($connection->fetchOne("SELECT item_category_id FROM austral_graphic_items_item WHERE keyname = 'badge'"), 'ON DELETE SET NULL');
  }

  /**
   * categoryNames
   *
   * @param GraphicItemsKit $kit
   *
   * @return list<string|null> the names of the categories by position
   */
  private function categoryNames(GraphicItemsKit $kit): array
  {
    return array_map(static fn (ItemCategory $category): ?string => $category->getName(), $kit->doctrine->getRepository(ItemCategory::class)->findBy([], ['position' => 'ASC']));
  }
}
