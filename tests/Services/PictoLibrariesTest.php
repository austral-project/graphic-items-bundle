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
use Austral\GraphicItemsBundle\Services\GraphicItemSvg;
use Austral\GraphicItemsBundle\Services\PictoLibraries;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use Austral\ToolsBundle\Services\Debug;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The libraries of the selector: their version (the ETag of their JSON) is a hash of their content.
 */
final class PictoLibrariesTest extends TestCase
{
  /**
   * @var GraphicItemsKit
   */
  private GraphicItemsKit $kit;

  /**
   * @var TemporaryFolder
   */
  private TemporaryFolder $folder;

  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $this->folder = new TemporaryFolder();
    $this->folder->file('first.svg');
  }

  /**
   * tearDown
   *
   * @return void
   */
  protected function tearDown(): void
  {
    $this->folder->remove();
  }

  /**
   * testTheVersionChangesWithTheFiles
   *
   * @return void
   */
  public function testTheVersionChangesWithTheFiles(): void
  {
    $version = $this->libraries()->getVersion('my-icons', 'en');
    self::assertNotNull($version);

    $this->kit->cache->clear();
    self::assertSame($version, $this->libraries()->getVersion('my-icons', 'en'), 'The same files after cache:clear.');

    $this->folder->file('second.svg');
    $this->kit->cache->clear();
    $added = $this->libraries()->getVersion('my-icons', 'en');
    self::assertNotSame($version, $added, 'A file added.');
    self::assertSame(['my-icons/first', 'my-icons/second'], array_keys($this->libraries()->export('my-icons', 'en') ?? []));

    $this->folder->file('first.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><path d="M0 0"/></svg>');
    $this->kit->cache->clear();
    self::assertNotSame($added, $this->libraries()->getVersion('my-icons', 'en'), 'A file changed.');
  }

  /**
   * testTheVersionIsReadFromTheCache
   * The files and the library are not read again for a browser that has it.
   *
   * @return void
   */
  public function testTheVersionIsReadFromTheCache(): void
  {
    $this->libraries()->getVersion('my-icons', 'en');
    $computed = $this->kit->cache->computed;
    $this->kit->cache->keys = [];

    $this->libraries()->getVersion('my-icons', 'en');

    self::assertCount(1, $this->kit->cache->keys);
    self::assertSame($computed, $this->kit->cache->computed);
  }

  /**
   * testTheCustomPictosAndTheUnknownLibrariesHaveNoVersion
   *
   * @return void
   */
  public function testTheCustomPictosAndTheUnknownLibrariesHaveNoVersion(): void
  {
    self::assertNull($this->libraries()->getVersion('custom', 'en'));
    self::assertNull($this->libraries()->getVersion('unknown', 'en'));
    self::assertNull($this->libraries()->export('unknown', 'en'));
  }

  /**
   * libraries
   * The libraries of a new request, on the cache of the kit.
   *
   * @return PictoLibraries
   */
  private function libraries(): PictoLibraries
  {
    return new PictoLibraries(
      new GraphicItemManagement([$this->kit->librarySource('my-icons', $this->folder->path)], $this->kit->customSource(), new Debug(), $this->kit->cache),
      new GraphicItemSvg($this->kit->svgSanitizer()),
      $this->createStub(UrlGeneratorInterface::class),
      $this->createStub(TranslatorInterface::class),
      $this->kit->cache
    );
  }
}
