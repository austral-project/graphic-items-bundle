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

namespace Austral\GraphicItemsBundle\Tests\Picto;

use Austral\DesignBundle\Picto\PictoProviderInterface;
use Austral\GraphicItemsBundle\Picto\GraphicItemsPictoProvider;
use Austral\GraphicItemsBundle\Services\GraphicItemSvg;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The provider of the pictos of the bundle for Austral:Picto of design-bundle: the SVG of simple-icons (color of the
 * brand), of the libraries and of the custom pictos (cleaned), an <img> for a custom picto that is not an SVG;
 * nothing for austral-picto (the files of design-bundle) nor for an unknown picto.
 */
final class GraphicItemsPictoProviderTest extends TestCase
{
  private GraphicItemsPictoProvider $provider;

  protected function setUp(): void
  {
    $kit = new GraphicItemsKit();
    $kit->item('Logo', 'logo', 'logo.png');
    $kit->item('Malicious', 'malicious', 'malicious.svg');
    $kit->save();
    $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
    $urlGenerator->method('generate')->willReturnCallback(static fn (string $name, array $parameters = []): string => '/graphic-items/icons/'.$parameters['keyname'].'.svg');
    $this->provider = new GraphicItemsPictoProvider($kit->management(), new GraphicItemSvg($kit->svgSanitizer()), $urlGenerator);
  }

  public function testAProviderOfDesignBundle(): void
  {
    self::assertInstanceOf(PictoProviderInterface::class, $this->provider);
  }

  public function testTheSvgOfALibrary(): void
  {
    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-simple-icons" style="--color-default-picto:#0866FF;', (string) $this->provider->find('simple-icons/facebook'));
    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-my-icons"', (string) $this->provider->find('my-icons/star'));
  }

  public function testACustomPictoIsCleaned(): void
  {
    $svg = (string) $this->provider->find('custom/malicious');

    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-custom"', $svg);
    self::assertStringNotContainsStringIgnoringCase('<script', $svg);
    self::assertStringNotContainsStringIgnoringCase('onload', $svg);
  }

  public function testACustomPictoThatIsNotAnSvgIsAnImage(): void
  {
    self::assertSame('<img src="/graphic-items/icons/custom/logo.svg" alt="" class="graphic-item category-custom">', $this->provider->find('custom/logo'));
  }

  public function testNothingForAustralPictoNorForAnUnknownPicto(): void
  {
    self::assertNull($this->provider->find('austral-picto/cog'), 'The files of design-bundle.');
    self::assertNull($this->provider->find('simple-icons/unknown'));
    self::assertNull($this->provider->find('unknown/cog'));
    self::assertNull($this->provider->find('cog'));
  }
}
