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

namespace Austral\GraphicItemsBundle\Tests\Services;

use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\ToolsBundle\Services\Debug;
use PHPUnit\Framework\TestCase;

/**
 * The pictos of every source, named <library>/<name>.
 */
final class GraphicItemManagementTest extends TestCase
{
  private GraphicItemsKit $kit;

  private GraphicItemManagement $management;

  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $this->kit->item('Badge', 'badge', 'badge.svg', $this->kit->category('Flags', 1));
    $this->kit->item('Logo', 'logo', 'logo.png');
    $this->kit->save();
    $this->management = $this->kit->management();
  }

  public function testTheSourcesByNameInTheOrderOfTheirPriorityThenTheCustomPictos(): void
  {
    self::assertSame(['austral-picto', 'simple-icons', 'my-icons', 'custom'], array_keys($this->management->getSources()));
  }

  public function testAPictoIsFoundByItsLibrary(): void
  {
    self::assertSame('austral-picto/cog', $this->management->getPicto('austral-picto/cog')?->getKeyname());
    self::assertSame('simple-icons/facebook', $this->management->getPicto('simple-icons/facebook')?->getKeyname());
    self::assertSame('my-icons/star', $this->management->getPicto('my-icons/star')?->getKeyname());
  }

  public function testACustomPictoIsFoundByItsLibrary(): void
  {
    self::assertSame('custom/badge', $this->management->getPicto('custom/badge')?->getKeyname());
  }

  public function testAnUnknownPictoIsNull(): void
  {
    self::assertNull($this->management->getPicto(null));
    self::assertNull($this->management->getPicto(''));
    self::assertNull($this->management->getPicto('cog'));
    self::assertNull($this->management->getPicto('unknown/cog'));
    self::assertNull($this->management->getPicto('austral-picto/unknown'));
    self::assertNull($this->management->getPicto('austral-picto/../simple-icons/facebook'));
    self::assertNull($this->management->getPicto('/austral-picto/cog'));
    // The names of the 3.1
    self::assertNull($this->management->getPicto('austral-picto-cog'));
    self::assertNull($this->management->getPicto('simple-icon-facebook'));
    self::assertNull($this->management->getPicto('custom-picto-badge'));
    self::assertNull($this->management->getPicto('my-icons-star'));
  }

  public function testThePictosOfEverySource(): void
  {
    $pictos = $this->management->getPictos();

    self::assertSame([
      'austral-picto/activity', 'austral-picto/cog',
      'simple-icons/facebook', 'simple-icons/dotnet', 'simple-icons/customslug',
      'my-icons/arrow-right', 'my-icons/broken', 'my-icons/star',
    ], array_slice(array_keys($pictos), 0, 8));
    self::assertEqualsCanonicalizing(['custom/badge', 'custom/logo'], array_slice(array_keys($pictos), 8));
  }

  public function testTheGroupsOfTheSelector(): void
  {
    $keys = array_map(static fn ($group): string => $group->key, $this->management->getGroups());

    self::assertSame(['austral-picto', 'simple-icons', 'my-icons'], array_slice($keys, 0, 3));
    self::assertContains('custom-default', $keys);
    self::assertCount(5, $keys);
  }

  public function testASourceOfTheSameNameAsAnotherIsIgnored(): void
  {
    $management = new GraphicItemManagement(
      [$this->kit->librarySource('my-icons'), $this->kit->librarySource('my-icons', GraphicItemsKit::SIMPLE_ICONS.'/icons')],
      $this->kit->customSource(),
      new Debug(),
      $this->kit->cache
    );

    self::assertNotNull($management->getPicto('my-icons/star'));
    self::assertNull($management->getPicto('my-icons/facebook'));
  }

  public function testTheSpriteHasThePictosOfFilesOnly(): void
  {
    $sprite = $this->management->spriteSVG()->output();

    self::assertStringContainsString('id="austral-picto/cog"', $sprite);
    self::assertStringContainsString('id="simple-icons/facebook"', $sprite);
    self::assertStringContainsString('id="my-icons/star"', $sprite);
    self::assertStringNotContainsString('id="my-icons/broken"', $sprite, 'A file that is not XML is ignored.');
    self::assertStringNotContainsString('custom/', $sprite, 'The custom pictos are not in the sprite.');
    self::assertSame(CustomPictoSource::NAME, array_key_last($this->management->getSources()));
  }

  /**
   * testTheKeyOfTheSpriteIsDerivedFromTheKeysOfTheSources
   * The key reads no file: it is made of the keys of the lists of the sources of files, and changes with them.
   *
   * @return void
   */
  public function testTheKeyOfTheSpriteIsDerivedFromTheKeysOfTheSources(): void
  {
    $key = $this->management->getSpriteCacheKey();

    self::assertStringStartsWith('austral_graphic_items.sprite.', $key);
    self::assertSame($key, $this->kit->management()->getSpriteCacheKey(), 'The same sources give the same key.');
    self::assertSame([], $this->kit->cache->keys, 'No list of a source is read.');
    self::assertSame(0, $this->kit->cache->computed);

    $other = new GraphicItemManagement(
      [$this->kit->australPictoSource(), $this->kit->simpleIconsSource(), $this->kit->librarySource('my-icons', GraphicItemsKit::SIMPLE_ICONS.'/icons')],
      $this->kit->customSource(),
      new Debug(),
      $this->kit->cache
    );
    self::assertNotSame($key, $other->getSpriteCacheKey(), 'Another folder of a library gives another key.');
  }

  /**
   * testTheSpriteIsBuiltOnceThenReadFromTheCache
   *
   * @return void
   */
  public function testTheSpriteIsBuiltOnceThenReadFromTheCache(): void
  {
    $output = $this->management->getSpriteOutput();

    self::assertSame($this->management->spriteSVG()->output(), $output);
    self::assertContains($this->management->getSpriteCacheKey(), $this->kit->cache->keys);
    $computed = $this->kit->cache->computed;

    self::assertSame($output, $this->kit->management()->getSpriteOutput());
    self::assertSame($computed, $this->kit->cache->computed, 'Neither the sprite nor the lists of the sources are built again.');
  }
}
