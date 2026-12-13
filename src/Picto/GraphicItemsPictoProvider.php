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

namespace Austral\GraphicItemsBundle\Picto;

use Austral\DesignBundle\Picto\PictoProviderInterface;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Services\GraphicItemSvg;
use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Austral Graphic Items Picto Provider.
 *
 * The pictos of graphic-items-bundle for Austral:Picto of design-bundle (tag austral.design.picto_provider), asked
 * after the files of austral_design.picto: simple-icons, the libraries of extend_libraries_picto and the custom
 * pictos. An SVG is given by GraphicItemSvg (the file of a custom picto cleaned, the color of the brand of Simple
 * Icons), a custom picto that is not an SVG is an <img> of the route austral_graphic_items_icon. The pictos of
 * austral-picto are the files of design-bundle: not given here.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class GraphicItemsPictoProvider implements PictoProviderInterface
{
  /**
   * GraphicItemsPictoProvider constructor
   *
   * @param GraphicItemManagement $graphicItemManagement
   * @param GraphicItemSvg        $graphicItemSvg
   * @param UrlGeneratorInterface $urlGenerator
   */
  public function __construct(
    private GraphicItemManagement $graphicItemManagement,
    private GraphicItemSvg $graphicItemSvg,
    private UrlGeneratorInterface $urlGenerator,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function find(string $name): ?string
  {
    if (str_starts_with($name, AustralPictoSource::NAME.'/'))
    {
      return null;
    }
    $picto = $this->graphicItemManagement->getPicto($name);
    if (null === $picto || null === $picto->getKeyname())
    {
      return null;
    }
    if ($picto->getIsSVG())
    {
      return $this->graphicItemSvg->render($picto);
    }

    return '<img '.GraphicItemSvg::attributes([
      'src' => $this->urlGenerator->generate('austral_graphic_items_icon', ['keyname' => $picto->getKeyname()]),
      'alt' => '',
      'class' => 'graphic-item category-'.$picto->getCategory(),
    ]).'>';
  }
}
