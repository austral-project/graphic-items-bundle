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

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\ToolsBundle\AustralTools;

/**
 * Austral Graphic Item Svg.
 *
 * The markup of the SVG of a picto, inserted in a page by Austral:GraphicItem, the provider of pictos of design-bundle
 * (GraphicItemsPictoProvider) and the JSON of the libraries: the content of its file (the file of a custom picto
 * cleaned first, SvgSanitizer), without XML declaration nor doctype, with aria-hidden="true", the classes
 * "picto-item-svg category-<library>" and, for Simple Icons, the color of the brand in --color-default-picto. Options:
 * titleRemove (the title is removed) and idReplace (the ids of the SVG get a random suffix, unique on the page).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class GraphicItemSvg
{
  /**
   * GraphicItemSvg constructor
   *
   * @param SvgSanitizer $svgSanitizer
   */
  public function __construct(private SvgSanitizer $svgSanitizer)
  {
  }

  /**
   * render
   *
   * @param Picto $picto
   * @param bool  $titleRemove
   * @param bool  $idReplace
   *
   * @return string|null The SVG, null for a picto without file or whose file is not an SVG
   */
  public function render(Picto $picto, bool $titleRemove = true, bool $idReplace = true): ?string
  {
    $path = $picto->getPath();
    if (null === $path || !$picto->getIsSVG())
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

    if ($titleRemove)
    {
      $svg = (string) preg_replace('/<title\b[^>]*>.*?<\/title>/is', '', $svg);
    }
    if ($idReplace)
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
  public static function attributes(array $attributes): string
  {
    $html = [];
    foreach ($attributes as $name => $value)
    {
      $html[] = $name.'="'.htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8').'"';
    }

    return implode(' ', $html);
  }
}
