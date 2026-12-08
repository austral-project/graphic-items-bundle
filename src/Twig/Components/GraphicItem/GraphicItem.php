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

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\ToolsBundle\AustralTools;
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
 * cleaned (SvgSanitizer). Options: titleRemove (the title is removed, true by default) and idReplace (the ids of the
 * SVG get a random suffix, unique on the page, true by default).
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
   * @var string alternative text of the img of a custom picto that is not an SVG
   */
  public string $alt = '';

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
   * @param SvgSanitizer          $svgSanitizer
   */
  public function __construct(
    private readonly GraphicItemManagement $graphicItemManagement,
    private readonly UrlGeneratorInterface $urlGenerator,
    private readonly SvgSanitizer $svgSanitizer,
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
    $resolver->setDefault('alt', '')
      ->setAllowedTypes('alt', ['string']);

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
      $this->svg = $this->svg($picto);
    }
    else
    {
      $this->src = $this->urlGenerator->generate('austral_graphic_items_icon', ['keyname' => $picto->getKeyname()]);
    }

    return $data;
  }

  /**
   * svg
   * The content of the file with the attributes of the picto, without title and with unique ids by default. A
   * custom picto is cleaned first.
   *
   * @param Picto $picto
   *
   * @return string|null
   */
  private function svg(Picto $picto): ?string
  {
    $path = $picto->getPath();
    if (null === $path)
    {
      return null;
    }
    if (CustomPictoSource::NAME === $picto->getCategory())
    {
      $content = $this->svgSanitizer->sanitizeFile($path);
    }
    else
    {
      $content = is_file($path) ? file_get_contents($path) : false;
    }
    if (!\is_string($content) || !str_contains($content, '<svg'))
    {
      return null;
    }
    // The XML declaration and the doctype are not allowed in HTML
    $content = (string) preg_replace('/<\?xml\b.*?\?>|<!DOCTYPE\b[^>]*>/is', '', $content);

    $attributes = [
      'aria-hidden' => 'true',
      'class' => 'picto-item-svg category-'.$picto->getCategory(),
    ];
    if (null !== $picto->getHexa() && '' !== $picto->getHexa())
    {
      // Color of the brand (as in 3.1), also given to --picto-svg-color: the theme of Austral:Picto colors the paths
      // of the SVG with this variable, read on the svg before the one of the picto
      $attributes['style'] = "--color-default-picto:#{$picto->getHexa()};--picto-svg-color:var(--color-default-picto)";
    }
    $svg = (string) preg_replace('/<svg\b/i', '<svg '.self::attributes($attributes), trim($content), 1);

    if ($this->titleRemove)
    {
      $svg = (string) preg_replace('/<title\b[^>]*>.*?<\/title>/is', '', $svg);
    }
    if ($this->idReplace)
    {
      $suffix = AustralTools::random(4);
      preg_match_all('/\sid="([^"]+)"/', $svg, $matches);
      $svg = (string) preg_replace_callback('/(\sid=")([^"]+)"/', static fn (array $match): string => "{$match[1]}{$match[2]}-{$suffix}\"", $svg);
      foreach (array_unique($matches[1]) as $id)
      {
        $svg = (string) preg_replace_callback('/#'.preg_quote($id, '/').'(?![\w-])/', static fn (): string => "#{$id}-{$suffix}", $svg);
      }
    }

    return $svg;
  }

  /**
   * attributes
   *
   * @param array<string, string> $attributes
   *
   * @return string The attributes, their values escaped
   */
  private static function attributes(array $attributes): string
  {
    $html = [];
    foreach ($attributes as $name => $value)
    {
      $html[] = $name.'="'.htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8').'"';
    }

    return implode(' ', $html);
  }
}
