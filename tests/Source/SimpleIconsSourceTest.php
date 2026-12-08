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

use Austral\GraphicItemsBundle\Source\SimpleIconsSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\CountingCache;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The icons of simple-icons/simple-icons, read in a false package of tests/Fixtures/simple-icons
 * (data/simple-icons.json, a list of icons, and icons/<slug>.svg).
 */
final class SimpleIconsSourceTest extends TestCase
{
  public function testTheIconsAreNamedInTheFormatFolderWithTheColorOfTheBrand(): void
  {
    $source = new GraphicItemsKit()->simpleIconsSource();

    self::assertSame('simple-icons', $source->getName());
    self::assertSame(['simple-icons/facebook', 'simple-icons/dotnet', 'simple-icons/customslug'], array_keys($source->all()));

    $facebook = $source->get('simple-icons/facebook');
    self::assertNotNull($facebook);
    self::assertSame('facebook', $facebook->getKeynameReal());
    self::assertSame('Facebook', $facebook->getTitle());
    self::assertSame('0866FF', $facebook->getHexa());
    self::assertSame('simple-icons', $facebook->getCategory());
    self::assertTrue($facebook->getIsSVG());
    self::assertSame('0 0 24 24', $facebook->getViewBox());
    self::assertSame(realpath(GraphicItemsKit::SIMPLE_ICONS.'/icons/facebook.svg'), realpath((string) $facebook->getPath()));
  }

  public function testTheSlugOfTheDataIsUsedWhenThereIsOne(): void
  {
    $icon = new GraphicItemsKit()->simpleIconsSource()->get('simple-icons/customslug');

    self::assertNotNull($icon);
    self::assertSame('Brand With Slug', $icon->getTitle());
    self::assertSame('FF0000', $icon->getHexa());
  }

  public function testTheIconsWithoutFileOrTitleAreIgnored(): void
  {
    $source = new GraphicItemsKit()->simpleIconsSource();

    self::assertNull($source->get('simple-icons/withoutfile'));
    self::assertCount(3, $source->all());
    self::assertNull($source->get('simple-icon-facebook'), 'The prefixes of the 3.1 are not known.');
  }

  public function testAPackageWithoutDataGivesNoIcon(): void
  {
    self::assertSame([], new SimpleIconsSource('/does/not/exist', new CountingCache())->all());
    self::assertSame([], new SimpleIconsSource(__DIR__.'/../Fixtures/library', new CountingCache())->groups());
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function titles(): iterable
  {
    yield 'lower case' => ['Facebook', 'facebook'];
    yield 'dot' => ['.NET', 'dotnet'];
    yield 'plus' => ['Google+', 'googleplus'];
    yield 'ampersand' => ['AT&T', 'atandt'];
    yield 'spaces and dashes' => ['Brand With-Dash', 'brandwithdash'];
    yield 'accents' => ['Citroën', 'citroen'];
    yield 'special letters' => ['Łódź', 'lodz'];
  }

  #[DataProvider('titles')]
  public function testTheSlugOfATitleIsTheOneOfTheSdkOfSimpleIcons(string $title, string $slug): void
  {
    self::assertSame($slug, SimpleIconsSource::titleToSlug($title));
  }

  /**
   * The package installed with the bundle (simple-icons/simple-icons 15): every icon of its data has its file.
   */
  public function testThePackageOfSimpleIcons(): void
  {
    $path = __DIR__.'/../../vendor/simple-icons/simple-icons';
    $data = json_decode((string) file_get_contents($path.'/data/simple-icons.json'), true);
    self::assertIsArray($data);
    self::assertTrue(array_is_list($data), 'data/simple-icons.json is a list of icons.');

    $source = new SimpleIconsSource($path, new CountingCache());
    self::assertCount(\count($data), $source->all());

    $dotnet = $source->get('simple-icons/dotnet');
    self::assertNotNull($dotnet);
    self::assertSame('.NET', $dotnet->getTitle());
    self::assertSame('512BD4', $dotnet->getHexa());
    self::assertSame('0 0 24 24', $dotnet->getViewBox());
    self::assertNotNull($source->get('simple-icons/github'));
  }

  public function testTheListIsKeptInTheCache(): void
  {
    $kit = new GraphicItemsKit();
    $kit->simpleIconsSource()->all();
    $kit->simpleIconsSource()->get('simple-icons/facebook');

    self::assertSame(1, $kit->cache->computed);
    self::assertStringStartsWith('austral_graphic_items.simple_icons.', $kit->cache->keys[0]);
  }

  public function testTheGroupOfTheSelector(): void
  {
    $groups = new GraphicItemsKit()->simpleIconsSource()->groups();

    self::assertCount(1, $groups);
    self::assertSame('simple-icons', $groups[0]->key);
    self::assertSame('graphic-item.type.simple-icon', $groups[0]->label);
    self::assertTrue($groups[0]->translateLabel);
  }

  /**
   * testTheSlugsThatAreNotASegmentAreIgnored
   * A slug of the data cannot lead out of the folder icons of the package.
   *
   * @return void
   */
  public function testTheSlugsThatAreNotASegmentAreIgnored(): void
  {
    $package = new TemporaryFolder();
    try
    {
      $package->file('icons/valid.svg');
      $package->file('icons/..svg');
      $package->file('data/secret.svg');
      $package->file('data/simple-icons.json', (string) json_encode([
        ['title' => 'Valid', 'slug' => 'valid', 'hex' => '000000'],
        ['title' => 'Parent', 'slug' => '../data/secret', 'hex' => '000000'],
        ['title' => 'Dot', 'slug' => '.', 'hex' => '000000'],
        ['title' => 'Empty', 'slug' => '', 'hex' => '000000'],
      ]));

      self::assertSame(['simple-icons/valid'], array_keys(new SimpleIconsSource($package->path, new CountingCache())->all()));
    }
    finally
    {
      $package->remove();
    }
  }
}
