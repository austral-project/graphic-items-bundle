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

namespace Austral\GraphicItemsBundle\Services;

use Symfony\UX\TwigComponent\ComponentRendererInterface;

/**
 * Austral Graphic Item Renderer.
 *
 * The HTML of a picto from PHP (the bundles that build HTML outside a template): the Twig component
 * Austral:GraphicItem rendered with its props. Public: austral.graphic_items.renderer.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class GraphicItemRenderer
{
  /**
   * Name of the Twig component of a picto.
   */
  public const string COMPONENT = 'Austral:GraphicItem';

  /**
   * GraphicItemRenderer constructor
   *
   * @param ComponentRendererInterface $componentRenderer
   */
  public function __construct(private readonly ComponentRendererInterface $componentRenderer)
  {
  }

  /**
   * render
   *
   * @param string|null          $keyname <library>/<name> (austral-picto/cog, simple-icons/facebook, custom/<keyname>)
   * @param array<string, mixed> $props   other props of Austral:GraphicItem (size, theme, titleRemove, idReplace,
   *                                      class, alt)
   *
   * @return string The HTML of the picto, "" for an unknown picto
   */
  public function render(?string $keyname, array $props = []): string
  {
    if (null === $keyname || '' === $keyname)
    {
      return '';
    }

    return $this->componentRenderer->createAndRender(self::COMPONENT, ['keyname' => $keyname] + $props);
  }
}
