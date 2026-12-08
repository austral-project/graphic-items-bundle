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

  public function testDeletingACategoryKeepsItsItemsWithoutCategoryInTheDatabase(): void
  {
    $connection = $this->kit->doctrine->getConnection();
    $connection->executeStatement('PRAGMA foreign_keys = ON');
    $id = $connection->fetchOne("SELECT id FROM austral_graphic_items_item_category WHERE keyname = 'flags'");
    $connection->executeStatement('DELETE FROM austral_graphic_items_item_category WHERE id = ?', [$id]);

    self::assertNull($connection->fetchOne("SELECT item_category_id FROM austral_graphic_items_item WHERE keyname = 'badge'"), 'ON DELETE SET NULL');
  }
}
