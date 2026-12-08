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

use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\UX\TwigComponent\ComponentRendererInterface;

/**
 * The rendering of a picto from PHP: the component Austral:GraphicItem.
 */
final class GraphicItemRendererTest extends TestCase
{
  public function testThePictoIsTheComponentAustralGraphicItem(): void
  {
    $componentRenderer = $this->createMock(ComponentRendererInterface::class);
    $componentRenderer->expects(self::once())
      ->method('createAndRender')
      ->with('Austral:GraphicItem', ['keyname' => 'simple-icons/facebook', 'size' => 'sm', 'titleRemove' => false])
      ->willReturn('<svg/>');

    $html = new GraphicItemRenderer($componentRenderer)->render('simple-icons/facebook', ['size' => 'sm', 'titleRemove' => false]);

    self::assertSame('<svg/>', $html);
  }

  public function testTheKeynameOfTheArgumentWins(): void
  {
    $componentRenderer = $this->createMock(ComponentRendererInterface::class);
    $componentRenderer->expects(self::once())
      ->method('createAndRender')
      ->with('Austral:GraphicItem', ['keyname' => 'austral-picto/cog'])
      ->willReturn('');

    new GraphicItemRenderer($componentRenderer)->render('austral-picto/cog', ['keyname' => 'austral-picto/activity']);
  }

  public function testNoKeynameIsNoHtml(): void
  {
    $componentRenderer = $this->createMock(ComponentRendererInterface::class);
    $componentRenderer->expects(self::never())->method('createAndRender');
    $renderer = new GraphicItemRenderer($componentRenderer);

    self::assertSame('', $renderer->render(null));
    self::assertSame('', $renderer->render(''));
  }
}
