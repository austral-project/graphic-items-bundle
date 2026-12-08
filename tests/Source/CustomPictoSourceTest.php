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

namespace Austral\GraphicItemsBundle\Tests\Source;

use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\PictoFileMapping;
use PHPUnit\Framework\TestCase;

/**
 * The custom pictos of the database (SQLite in memory), named custom/<keyname>, grouped by category.
 */
final class CustomPictoSourceTest extends TestCase
{
  private GraphicItemsKit $kit;

  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $brands = $this->kit->category('Brands', 2);
    $flags = $this->kit->category('Flags', 1);
    $this->kit->item('Logo', 'logo', 'logo.png', $brands);
    $this->kit->item('Badge', 'badge', 'badge.svg', $flags);
    $this->kit->item('Another badge', 'another-badge', 'badge.svg', $brands);
    $this->kit->item('Without category', 'without-category', 'badge.svg');
    $this->kit->item('Without file', 'without-file', null, $brands);
    $this->kit->item('Missing file', 'missing-file', 'missing.svg', $brands);
    $this->kit->item('Without keyname', null, 'badge.svg', $brands);
    $this->kit->save();
  }

  public function testTheItemsWithAFileAreNamedInTheFormatFolder(): void
  {
    $source = $this->kit->customSource();

    self::assertSame('custom', $source->getName());
    self::assertEqualsCanonicalizing(['custom/badge', 'custom/another-badge', 'custom/logo', 'custom/without-category'], array_keys($source->all()));
    self::assertNull($source->get('custom/without-file'));
    self::assertNull($source->get('custom/missing-file'));
    self::assertNull($source->get('custom-picto-logo'), 'The prefixes of the 3.1 are not known.');

    $badge = $source->get('custom/badge');
    self::assertNotNull($badge);
    self::assertSame('custom', $badge->getCategory());
    self::assertSame('badge', $badge->getKeynameReal());
    self::assertSame('Badge', $badge->getTitle());
    self::assertTrue($badge->getIsSVG());
    self::assertSame(realpath(PictoFileMapping::UPLOAD_DIR.'/picto/badge.svg'), realpath((string) $badge->getPath()));

    $logo = $source->get('custom/logo');
    self::assertNotNull($logo);
    self::assertFalse($logo->getIsSVG(), 'A PNG is shown in an <img>.');
  }

  public function testTheFileIsTheOneOfTheMappingOfEntityFileBundle(): void
  {
    $this->kit->customSource()->all();

    self::assertNotSame([], $this->kit->mapping->calls);
    self::assertSame([Item::class, FieldFileMapping::class, 'picto'], $this->kit->mapping->calls[0]);
  }

  /**
   * The place of the group of the items without category depends on the database (NULL first or last).
   */
  public function testTheGroupsAreTheCategoriesByPosition(): void
  {
    $groups = [];
    foreach ($this->kit->customSource()->groups() as $group)
    {
      $groups[$group->label] = $group;
    }

    self::assertSame(['Flags', 'Brands'], array_values(array_filter(array_keys($groups), static fn (string $label): bool => 'graphic-item.type.custom-picto' !== $label)));
    self::assertFalse($groups['Flags']->translateLabel);
    self::assertSame(['custom/badge'], array_keys($groups['Flags']->pictos));
    self::assertSame(['custom/another-badge', 'custom/logo'], array_keys($groups['Brands']->pictos), 'By name in a category.');
    self::assertStringStartsWith('custom-', $groups['Flags']->key);
    self::assertNotSame($groups['Flags']->key, $groups['Brands']->key);

    $default = $groups['graphic-item.type.custom-picto'] ?? null;
    self::assertNotNull($default);
    self::assertTrue($default->translateLabel);
    self::assertSame('custom-default', $default->key);
    self::assertSame(['custom/without-category'], array_keys($default->pictos));
  }

  public function testTheItemsAreReadOnceByRequestAndNeverCached(): void
  {
    $source = $this->kit->customSource();
    self::assertCount(4, $source->all());

    $this->kit->item('New', 'new', 'badge.svg');
    $this->kit->save();
    self::assertCount(4, $source->all(), 'Read once by request.');
    self::assertSame(0, $this->kit->cache->computed, 'Not in cache.system.');

    $source->reset();
    self::assertCount(5, $source->all(), 'A picto saved in the admin is seen at the next request.');
    self::assertNotNull($source->get('custom/new'));
  }

  /**
   * testTheKeynamesThatAreNotASegmentAreIgnored
   * The keyname of an item is a segment of the route austral_graphic_items_icon.
   *
   * @return void
   */
  public function testTheKeynamesThatAreNotASegmentAreIgnored(): void
  {
    foreach (['..', '.', 'a/b', '../logo', ''] as $keyname)
    {
      $this->kit->item("Invalid {$keyname}", $keyname, 'badge.svg');
    }
    $this->kit->save();

    $source = $this->kit->customSource();

    self::assertEqualsCanonicalizing(['custom/badge', 'custom/another-badge', 'custom/logo', 'custom/without-category'], array_keys($source->all()));
    self::assertNull($source->get('custom/..'));
    self::assertNull($source->get('custom/a/b'));
    foreach ($source->groups() as $group)
    {
      self::assertNotContains('custom/..', array_keys($group->pictos));
    }
  }
}
