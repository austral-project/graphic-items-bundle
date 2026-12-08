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

namespace Austral\GraphicItemsBundle\Tests\Resources;

use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The entities given to the applications are those of the tests, with the tables and the columns of the 3.1.
 */
final class SkeletonTest extends TestCase
{
  private const string SKELETON = __DIR__.'/../../src/Skeleton/Entity';

  private const string FIXTURES = __DIR__.'/../Fixtures/Entity';

  /**
   * @return iterable<string, array{string}>
   */
  public static function entities(): iterable
  {
    yield 'Item' => ['Item'];
    yield 'ItemCategory' => ['ItemCategory'];
  }

  /**
   * Same attributes (table, repository) as the fixtures, which the tests check on a real database.
   */
  #[DataProvider('entities')]
  public function testTheSkeletonIsTheEntityOfTheTests(string $entity): void
  {
    $skeleton = (string) file_get_contents(self::SKELETON."/{$entity}.php");
    $fixture = (string) file_get_contents(self::FIXTURES."/{$entity}.php");

    self::assertStringContainsString('namespace App\Entity\Austral\GraphicItemsBundle;', $skeleton);
    self::assertStringContainsString("class {$entity} extends Base{$entity}", $skeleton);
    self::assertSame($this->attributes($fixture), $this->attributes($skeleton));
  }

  public function testTheDefaultClassesOfTheConfigurationAreTheSkeletons(): void
  {
    self::assertStringContainsString("defaultValue('App\\Entity\\Austral\\GraphicItemsBundle\\Item')", (string) file_get_contents(__DIR__.'/../../src/DependencyInjection/Configuration.php'));
    self::assertStringContainsString("defaultValue('App\\Entity\\Austral\\GraphicItemsBundle\\ItemCategory')", (string) file_get_contents(__DIR__.'/../../src/DependencyInjection/Configuration.php'));
  }

  public function testTheTablesAndTheirColumnsOfThe31(): void
  {
    $connection = new GraphicItemsKit()->doctrine->getConnection();

    self::assertSame(['created', 'id', 'item_category_id', 'keyname', 'name', 'picto', 'picto_alt', 'picto_reelname', 'updated'], $this->columns($connection, 'austral_graphic_items_item'));
    self::assertSame(['created', 'id', 'keyname', 'name', 'position', 'updated'], $this->columns($connection, 'austral_graphic_items_item_category'));

    $foreignKeys = $connection->fetchAllAssociative("PRAGMA foreign_key_list('austral_graphic_items_item')");
    self::assertCount(1, $foreignKeys);
    self::assertSame('austral_graphic_items_item_category', $foreignKeys[0]['table']);
    self::assertSame('item_category_id', $foreignKeys[0]['from']);
    self::assertSame('SET NULL', $foreignKeys[0]['on_delete']);
  }

  /**
   * The columns of a table of the SQLite database of the tests, sorted.
   *
   * @return list<string>
   */
  private function columns(Connection $connection, string $table): array
  {
    $columns = array_map(static fn (array $column): string => (string) $column['name'], $connection->fetchAllAssociative("PRAGMA table_info('{$table}')"));
    sort($columns);

    return $columns;
  }

  /**
   * @return list<string>
   */
  private function attributes(string $source): array
  {
    preg_match_all('/^#\[ORM\\\\.+$/m', $source, $matches);

    return $matches[0];
  }
}
