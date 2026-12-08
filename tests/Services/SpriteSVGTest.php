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

use Austral\GraphicItemsBundle\Services\SpriteSVG;
use PHPUnit\Framework\TestCase;

/**
 * The sprite of the SVG files: a <g> by file, ids prefixed and colors replaced (as in 3.1).
 */
final class SpriteSVGTest extends TestCase
{
  private const string ACTIVITY = __DIR__.'/../Fixtures/pictos/design/austral-picto/activity.svg';

  private const string COG = __DIR__.'/../Fixtures/pictos/design/austral-picto/cog.svg';

  public function testEveryFileIsAGroupNamedByItsKeyname(): void
  {
    $xml = new SpriteSVG()
      ->add('austral-picto/activity', self::ACTIVITY)
      ->add('austral-picto/cog', self::COG)
      ->output();

    $document = new \DOMDocument();
    self::assertTrue($document->loadXML($xml), 'The sprite is valid XML.');
    self::assertSame(SpriteSVG::SVG_NS, $document->documentElement?->namespaceURI);

    $ids = [];
    foreach ($document->getElementsByTagNameNS(SpriteSVG::SVG_NS, 'g') as $group)
    {
      if ($group->parentNode === $document->documentElement)
      {
        $ids[] = $group->getAttribute('id');
      }
    }
    self::assertSame(['austral-picto/activity', 'austral-picto/cog'], $ids);
  }

  public function testTheIdsAreUniqueAndTheColorsReplaced(): void
  {
    $xml = new SpriteSVG()
      ->add('austral-picto/activity', self::ACTIVITY)
      ->add('austral-picto/activity-2', self::ACTIVITY)
      ->output();

    self::assertStringContainsString('id="x0clip"', $xml);
    self::assertStringContainsString('id="x1clip"', $xml);
    self::assertStringContainsString('clip-path="url(#x0clip)"', $xml);
    self::assertStringContainsString('clip-path="url(#x1clip)"', $xml);
    self::assertStringContainsString('fill:'.SpriteSVG::DEFAULT_COLOR.';', $xml);
    self::assertStringNotContainsString('#ff0000', $xml);
  }

  public function testAFileThatIsNotXmlIsIgnored(): void
  {
    $xml = new SpriteSVG()
      ->add('my-icons/broken', __DIR__.'/../Fixtures/library/broken.svg')
      ->add('missing', '/does/not/exist.svg')
      ->output();

    self::assertStringNotContainsString('my-icons/broken', $xml);
    self::assertStringNotContainsString('missing', $xml);
  }

  public function testTheExternalEntitiesAreNotLoaded(): void
  {
    $file = tempnam(sys_get_temp_dir(), 'austral_svg_');
    self::assertIsString($file);
    file_put_contents($file, '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY secret SYSTEM "file://'.__FILE__.'">]><svg xmlns="http://www.w3.org/2000/svg"><text>&secret;</text></svg>');

    try
    {
      $xml = new SpriteSVG()->add('xxe', $file)->output();
    }
    finally
    {
      unlink($file);
    }

    self::assertStringNotContainsString('SpriteSVGTest', $xml);
  }
}
