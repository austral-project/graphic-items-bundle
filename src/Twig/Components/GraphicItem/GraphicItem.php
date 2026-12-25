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

namespace Austral\GraphicItemsBundle\Twig\Components\GraphicItem;

use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Services\GraphicItemSvg;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral:GraphicItem.
 *
 * A picto named library/name: an SVG file in the component Austral:Picto of design-bundle, a custom picto that is
 * not an SVG in an img (route austral_graphic_items_icon). Nothing for an unknown picto.
 *
 *   <twig:Austral:GraphicItem keyname="simple-icons/facebook" size="sm"/>
 *
 * The svg gets aria-hidden="true", the classes "picto-item-svg category-<library>" and, for Simple Icons, the color
 * of the brand in --color-default-picto (shown in every theme of Austral:Picto). The SVG of a custom picto is
 * cleaned (SvgSanitizer); the markup of the SVG is built by GraphicItemSvg. Options: titleRemove (the title is
 * removed, true by default) and idReplace (the ids of the SVG get a random suffix, unique on the page, true by
 * default).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItem
{
  /**
   * @var string|null keyname of the picto, library/name
   */
  public ?string $keyname = null;

  /**
   * @var string size of Austral:Picto: sm, md or lg
   */
  public string $size = 'md';

  /**
   * @var string theme of Austral:Picto: fill, stroke or all
   */
  public string $theme = 'fill';

  /**
   * @var bool
   */
  public bool $titleRemove = true;

  /**
   * @var bool
   */
  public bool $idReplace = true;

  /**
   * @var string|null other classes of the picto
   */
  public ?string $class = null;

  /**
   * @var string|null alternative text of the img of a custom picto that is not an SVG: null for the one written in the
   *                  admin, "" for a decorative picto
   */
  public ?string $alt = null;

  /**
   * @var string|null the SVG of the picto, computed (not a prop)
   */
  private ?string $svg = null;

  /**
   * @var string|null the URL of the img of a custom picto that is not an SVG, computed (not a prop)
   */
  private ?string $src = null;

  /**
   * @var string|null the library of the picto, computed (not a prop)
   */
  private ?string $category = null;

  /**
   * GraphicItem constructor
   *
   * @param GraphicItemManagement $graphicItemManagement
   * @param UrlGeneratorInterface $urlGenerator
   * @param GraphicItemSvg        $graphicItemSvg
   */
  public function __construct(
    private readonly GraphicItemManagement $graphicItemManagement,
    private readonly UrlGeneratorInterface $urlGenerator,
    private readonly GraphicItemSvg $graphicItemSvg,
  ) {
  }

  /**
   * getSvg
   *
   * @return string|null
   */
  public function getSvg(): ?string
  {
    return $this->svg;
  }

  /**
   * getSrc
   *
   * @return string|null
   */
  public function getSrc(): ?string
  {
    return $this->src;
  }

  /**
   * getCategory
   *
   * @return string|null
   */
  public function getCategory(): ?string
  {
    return $this->category;
  }

  /**
   * preMount
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    // The computed values are not props
    unset($data['svg'], $data['src'], $data['category']);

    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('keyname', null)
      ->setAllowedTypes('keyname', ['null', 'string']);
    $resolver->setDefault('size', 'md')
      ->setAllowedValues('size', ['sm', 'md', 'lg']);
    $resolver->setDefault('theme', 'fill')
      ->setAllowedValues('theme', ['stroke', 'fill', 'all']);
    $resolver->setDefault('titleRemove', true)
      ->setAllowedTypes('titleRemove', ['bool']);
    $resolver->setDefault('idReplace', true)
      ->setAllowedTypes('idReplace', ['bool']);
    $resolver->setDefault('class', null)
      ->setAllowedTypes('class', ['null', 'string']);
    $resolver->setDefault('alt', null)
      ->setAllowedTypes('alt', ['null', 'string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   * The SVG of the picto, or the URL of its file when it is not an SVG.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    $picto = $this->graphicItemManagement->getPicto($this->keyname);
    if (null === $picto || null === $picto->getKeyname())
    {
      return $data;
    }
    $this->category = $picto->getCategory();
    if ($picto->getIsSVG())
    {
      $this->svg = $this->graphicItemSvg->render($picto, $this->titleRemove, $this->idReplace);
    }
    else
    {
      $this->src = $this->urlGenerator->generate('austral_graphic_items_icon', ['keyname' => $picto->getKeyname()]);
      $this->alt ??= $picto->getAlt() ?? '';
    }

    return $data;
  }
}
