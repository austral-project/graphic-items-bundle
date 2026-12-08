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

use Austral\GraphicItemsBundle\Model\PictoGroup;
use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The pictos of Austral:Picto: the sub-folder "austral-picto" of every folder of austral_design.picto, the folder of
 * the project first.
 */
final class AustralPictoSourceTest extends TestCase
{
  private const string PROJECT = __DIR__.'/../Fixtures/pictos/project/austral-picto';

  private const string DESIGN = __DIR__.'/../Fixtures/pictos/design/austral-picto';

  public function testThePictosAreNamedInTheFormatFolder(): void
  {
    $source = new GraphicItemsKit()->australPictoSource();

    self::assertSame('austral-picto', $source->getName());
    self::assertSame(['austral-picto/activity', 'austral-picto/cog'], array_keys($source->all()));

    $picto = $source->get('austral-picto/activity');
    self::assertNotNull($picto);
    self::assertSame('austral-picto/activity', $picto->getKeyname());
    self::assertSame('activity', $picto->getKeynameReal());
    self::assertSame('austral-picto', $picto->getCategory());
    self::assertSame('Activity', $picto->getTitle());
    self::assertTrue($picto->getIsSVG());
    self::assertSame('0 0 24 24', $picto->getViewBox());
    self::assertNull($picto->getHexa());
    self::assertSame(realpath(self::DESIGN.'/activity.svg'), realpath((string) $picto->getPath()));
  }

  public function testTheFirstFolderThatHasTheFileWins(): void
  {
    $picto = new GraphicItemsKit()->australPictoSource()->get('austral-picto/cog');

    self::assertNotNull($picto);
    self::assertSame(realpath(self::PROJECT.'/cog.svg'), realpath((string) $picto->getPath()));
    self::assertSame('0 0 32 32', $picto->getViewBox());

    $designOnly = new GraphicItemsKit()->australPictoSource([GraphicItemsKit::PICTO_FOLDERS[1]])->get('austral-picto/cog');
    self::assertNotNull($designOnly);
    self::assertSame(realpath(self::DESIGN.'/cog.svg'), realpath((string) $designOnly->getPath()));
  }

  public function testTheSubFoldersAndTheOtherFilesAreNotRead(): void
  {
    $source = new GraphicItemsKit()->australPictoSource();

    self::assertNull($source->get('austral-picto/ignored'));
    self::assertNull($source->get('austral-picto/sub/ignored'));
    self::assertNull($source->get('austral-picto/readme'));
    self::assertNull($source->get('cog'), 'The names without library of the 3.1 are not known.');
    self::assertNull($source->get('austral-picto-cog'), 'The prefixes of the 3.1 are not known.');
  }

  public function testAMissingFolderGivesNoPicto(): void
  {
    $source = new GraphicItemsKit()->australPictoSource(['/does/not/exist']);

    self::assertSame([], $source->all());
    self::assertSame([], $source->groups());
  }

  public function testTheListIsReadOnceAndKeptInTheCache(): void
  {
    $kit = new GraphicItemsKit();
    $source = $kit->australPictoSource();
    $source->all();
    $source->get('austral-picto/cog');
    self::assertSame(1, $kit->cache->computed);

    // Another request (another instance, or after reset()): the list comes from the cache
    $source->reset();
    $source->all();
    $kit->australPictoSource()->get('austral-picto/cog');
    self::assertSame(1, $kit->cache->computed);
    self::assertStringStartsWith('austral_graphic_items.austral_picto.', $kit->cache->keys[0]);

    // Other folders: another key
    $kit->australPictoSource([GraphicItemsKit::PICTO_FOLDERS[1]])->all();
    self::assertSame(2, $kit->cache->computed);
    self::assertNotSame($kit->cache->keys[0], end($kit->cache->keys));

    // cache:clear
    $kit->cache->clear();
    $kit->australPictoSource()->all();
    self::assertSame(3, $kit->cache->computed);
  }

  public function testResetForgetsThePictosOfTheRequest(): void
  {
    $source = new GraphicItemsKit()->australPictoSource();
    self::assertInstanceOf(ResetInterface::class, $source);

    $pictos = $source->all();
    self::assertSame($pictos, $source->all(), 'Same instances during a request.');
    $source->reset();
    self::assertNotSame($pictos['austral-picto/cog'], $source->all()['austral-picto/cog']);
    self::assertEquals($pictos, $source->all());
  }

  public function testTheGroupOfTheSelector(): void
  {
    $groups = new GraphicItemsKit()->australPictoSource()->groups();

    self::assertCount(1, $groups);
    self::assertInstanceOf(PictoGroup::class, $groups[0]);
    self::assertSame(AustralPictoSource::NAME, $groups[0]->key);
    self::assertSame('graphic-item.type.austral-picto', $groups[0]->label);
    self::assertTrue($groups[0]->translateLabel);
    self::assertSame(['austral-picto/activity', 'austral-picto/cog'], array_keys($groups[0]->pictos));
  }

  /**
   * testTheInvalidNamesAndTheLinksOutsideTheFolderAreIgnored
   *
   * @return void
   */
  public function testTheInvalidNamesAndTheLinksOutsideTheFolderAreIgnored(): void
  {
    $outside = new TemporaryFolder();
    $folder = new TemporaryFolder();
    try
    {
      $secret = $outside->file('secret.svg');
      $folder->file('austral-picto/valid.svg');
      $folder->file('austral-picto/..svg');
      $folder->file('austral-picto/.svg');
      $folder->link('austral-picto/outside.svg', $secret);

      $source = new GraphicItemsKit()->australPictoSource([$folder->path, ...GraphicItemsKit::PICTO_FOLDERS]);

      self::assertSame(['austral-picto/activity', 'austral-picto/cog', 'austral-picto/valid'], array_keys($source->all()));
    }
    finally
    {
      $folder->remove();
      $outside->remove();
    }
  }
}
