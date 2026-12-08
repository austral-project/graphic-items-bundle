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

use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use PHPUnit\Framework\TestCase;

/**
 * A library of extend_libraries_picto: the SVG files of its folder, named <library>/<file>.
 */
final class LibraryPictoSourceTest extends TestCase
{
  public function testThePictosAreNamedWithTheNameOfTheLibrary(): void
  {
    $source = new GraphicItemsKit()->librarySource();

    self::assertSame('my-icons', $source->getName());
    self::assertSame(['my-icons/arrow-right', 'my-icons/broken', 'my-icons/star'], array_keys($source->all()));

    $picto = $source->get('my-icons/arrow-right');
    self::assertNotNull($picto);
    self::assertSame('my-icons', $picto->getCategory());
    self::assertSame('arrow-right', $picto->getKeynameReal());
    self::assertSame('Arrow right', $picto->getTitle());
    self::assertSame('0 0 16 16', $picto->getViewBox());
    self::assertTrue($picto->getIsSVG());
    self::assertNull($source->get('my-icons-star'), 'The prefixes of the 3.1 are not known.');
  }

  public function testAFileWithoutViewBoxHasAnEmptyViewBox(): void
  {
    $picto = new GraphicItemsKit()->librarySource()->get('my-icons/broken');

    self::assertNotNull($picto);
    self::assertSame('', $picto->getViewBox());
  }

  public function testEveryLibraryHasItsKeyInTheCache(): void
  {
    $kit = new GraphicItemsKit();
    $kit->librarySource('my-icons')->all();
    $kit->librarySource('other-icons')->all();
    $kit->librarySource('my-icons')->all();

    self::assertSame(2, $kit->cache->computed);
    self::assertStringStartsWith('austral_graphic_items.library.', $kit->cache->keys[0]);
    self::assertNotSame($kit->cache->keys[0], $kit->cache->keys[1]);
    self::assertSame(['other-icons/arrow-right', 'other-icons/broken', 'other-icons/star'], array_keys($kit->librarySource('other-icons')->all()));
  }

  public function testTheGroupIsTheNameOfTheLibraryNotTranslated(): void
  {
    $groups = new GraphicItemsKit()->librarySource()->groups();

    self::assertCount(1, $groups);
    self::assertSame('my-icons', $groups[0]->key);
    self::assertSame('my-icons', $groups[0]->label);
    self::assertFalse($groups[0]->translateLabel);
  }

  public function testAMissingFolderGivesNoPicto(): void
  {
    $source = new GraphicItemsKit()->librarySource('missing', '/does/not/exist');

    self::assertSame([], $source->all());
    self::assertSame([], $source->groups());
  }

  /**
   * testTheNamesThatAreNotASegmentAreIgnored
   * The name of a picto is a segment of the route austral_graphic_items_icon: not empty, not "." nor "..".
   *
   * @return void
   */
  public function testTheNamesThatAreNotASegmentAreIgnored(): void
  {
    $folder = new TemporaryFolder();
    try
    {
      $folder->file('.svg');
      $folder->file('..svg');
      $folder->file('...svg');
      $folder->file('valid.svg');

      self::assertSame(['tmp/valid'], array_keys(new GraphicItemsKit()->librarySource('tmp', $folder->path)->all()));
    }
    finally
    {
      $folder->remove();
    }
  }

  /**
   * testALinkToAFileOutsideTheFolderIsIgnored
   * The real path of a file stays in the folder: a link cannot serve another file of the server.
   *
   * @return void
   */
  public function testALinkToAFileOutsideTheFolderIsIgnored(): void
  {
    $outside = new TemporaryFolder();
    $folder = new TemporaryFolder();
    try
    {
      $secret = $outside->file('secret.svg', '<svg xmlns="http://www.w3.org/2000/svg"><text>secret</text></svg>');
      $folder->file('valid.svg');
      $folder->file('sub/inner.svg');
      $folder->link('outside.svg', $secret);
      $folder->link('parent.svg', $folder->path.'/../'.basename($outside->path).'/secret.svg');
      $folder->link('inside.svg', $folder->path.'/sub/inner.svg');
      $folder->link('broken.svg', $folder->path.'/missing.svg');

      $source = new GraphicItemsKit()->librarySource('tmp', $folder->path);

      self::assertSame(['tmp/inside', 'tmp/valid'], array_keys($source->all()), 'A link to a file of the folder is kept.');
      self::assertNull($source->get('tmp/outside'));
      self::assertNull($source->get('tmp/parent'));
    }
    finally
    {
      $folder->remove();
      $outside->remove();
    }
  }
}
