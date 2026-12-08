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

namespace Austral\GraphicItemsBundle\Tests\DependencyInjection;

use Austral\GraphicItemsBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Yaml\Yaml;

/**
 * The configuration austral_graphic_items.
 */
final class ConfigurationTest extends TestCase
{
  public function testTheDefaults(): void
  {
    self::assertSame([
      'extend_libraries_picto' => [],
      'entities' => [
        'item' => 'App\Entity\Austral\GraphicItemsBundle\Item',
        'item_category' => 'App\Entity\Austral\GraphicItemsBundle\ItemCategory',
      ],
    ], self::process([]));
  }

  public function testALibraryHasAPath(): void
  {
    $config = self::process([['extend_libraries_picto' => ['icons' => ['path' => 'assets/icons'], 'brands2' => ['path' => '/assets/brands']]]]);

    self::assertSame(['icons' => ['path' => 'assets/icons'], 'brands2' => ['path' => '/assets/brands']], $config['extend_libraries_picto']);
  }

  /**
   * The name of the library is the first part of the names of its pictos (<name>/<file>): it is kept as written in
   * the configuration of the application (the example of Configuration is "my-icons").
   */
  public function testTheNameOfALibraryIsKeptAsWritten(): void
  {
    $config = self::process([Yaml::parse(<<<'YAML'
      extend_libraries_picto:
        my-icons:
          path: assets/my-icons
        my_brands:
          path: assets/brands
      YAML)]);

    self::assertSame(['my-icons', 'my_brands'], array_keys($config['extend_libraries_picto']));
  }

  /**
   * testTheDashAndTheUnderscoreAreNotMixed
   * normalizeKeys(false): "my-icons" is not turned into "my_icons", the two libraries are kept apart.
   *
   * @return void
   */
  public function testTheDashAndTheUnderscoreAreNotMixed(): void
  {
    $config = self::process([['extend_libraries_picto' => ['my-icons' => ['path' => 'assets/dash'], 'my_icons' => ['path' => 'assets/underscore']]]]);

    self::assertSame(['my-icons' => ['path' => 'assets/dash'], 'my_icons' => ['path' => 'assets/underscore']], $config['extend_libraries_picto']);
    self::assertTrue(Configuration::isValidLibraryNames(['my-icons' => []]));
    self::assertFalse(Configuration::isValidLibraryNames(['austral-picto' => []]));
    self::assertFalse(Configuration::isValidLibraryNames(['simple-icons' => []]));
  }

  /**
   * testAReservedNameWithADashIsRefusedFromYaml
   * Written in YAML as in an application, the reserved names with a dash are refused, not normalized.
   *
   * @return void
   */
  public function testAReservedNameWithADashIsRefusedFromYaml(): void
  {
    foreach (['austral-picto', 'simple-icons'] as $name)
    {
      try
      {
        self::process([Yaml::parse("extend_libraries_picto:\n  {$name}:\n    path: assets/icons\n")]);
        self::fail("\"{$name}\" is refused.");
      }
      catch (InvalidConfigurationException $exception)
      {
        self::assertStringContainsString($name, $exception->getMessage());
      }
    }
  }

  public function testTheKeyDataPathOfThe31IsRemoved(): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessageMatches('/data_path/');

    self::process([['extend_libraries_picto' => ['icons' => ['path' => 'assets/icons', 'data_path' => 'assets/icons.json']]]]);
  }

  public function testThePathIsRequired(): void
  {
    $this->expectException(InvalidConfigurationException::class);

    self::process([['extend_libraries_picto' => ['icons' => []]]]);
  }

  public function testThePathCannotBeEmpty(): void
  {
    $this->expectException(InvalidConfigurationException::class);

    self::process([['extend_libraries_picto' => ['icons' => ['path' => '']]]]);
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function invalidNames(): iterable
  {
    yield 'austral-picto' => ['austral-picto'];
    yield 'simple-icons' => ['simple-icons'];
    yield 'custom' => ['custom'];
    yield 'slash' => ['my/icons'];
    yield 'dot' => ['my.icons'];
    yield 'parent folder' => ['..'];
    yield 'space' => ['my icons'];
    yield 'first character' => ['_icons'];
    yield 'accent' => ['icônes'];
  }

  #[DataProvider('invalidNames')]
  public function testTheNamesOfTheLibrariesAreValidated(string $name): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessageMatches('/austral_graphic_items\.extend_libraries_picto/');

    self::process([['extend_libraries_picto' => [$name => ['path' => 'assets/icons']]]]);
  }

  public function testTheReservedNamesAreTheNamesOfTheSources(): void
  {
    self::assertSame(['austral-picto', 'simple-icons', 'custom'], Configuration::RESERVED_LIBRARIES);
  }

  public function testTheEntitiesOfTheApplication(): void
  {
    $config = self::process([['entities' => ['item' => 'App\Entity\Picto']]]);

    self::assertSame('App\Entity\Picto', $config['entities']['item']);
    self::assertSame('App\Entity\Austral\GraphicItemsBundle\ItemCategory', $config['entities']['item_category']);
  }

  public function testAnEntityCannotBeEmpty(): void
  {
    $this->expectException(InvalidConfigurationException::class);

    self::process([['entities' => ['item' => '']]]);
  }

  /**
   * @param list<array<string, mixed>> $configs
   *
   * @return array<string, mixed>
   */
  private static function process(array $configs): array
  {
    return new Processor()->processConfiguration(new Configuration(), $configs);
  }
}
