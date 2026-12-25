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

namespace Austral\GraphicItemsBundle\Sanitizer;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Austral SVG Sanitizer.
 *
 * The SVG of a file that is not of the bundle or of a library of the project (a custom picto, uploaded in the admin)
 * is never inserted as it is: it is cleaned with symfony/html-sanitizer, by an allow list of the elements and the
 * attributes of SVG (no script, foreignObject, style element, event attribute, external reference), and the result
 * is kept in cache.system (key: path, time of modification and size of the file).
 *
 * The SVG is parsed as HTML (inline SVG): the names of the elements and of the attributes are written in lower case
 * (viewbox, lineargradient), which the HTML parser of the browsers turns back into SVG names. The <title> and the
 * comments are removed. An SVG longer than MAX_LENGTH is refused, never cut.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class SvgSanitizer
{
  /**
   * Elements kept, in lower case.
   */
  public const array ELEMENTS = [
    'svg', 'g', 'defs', 'symbol', 'use', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
    'text', 'tspan', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'desc',
  ];

  /**
   * Attributes kept on these elements, in lower case.
   */
  public const array ATTRIBUTES = [
    'xmlns', 'xmlns:xlink', 'version', 'id', 'class', 'style', 'role', 'aria-hidden', 'aria-label', 'viewbox',
    'preserveaspectratio', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd',
    'points', 'transform', 'href', 'xlink:href', 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'clip-path',
    'clippathunits', 'mask', 'maskunits', 'maskcontentunits', 'stroke', 'stroke-width', 'stroke-linecap',
    'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity',
    'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod', 'fx', 'fy',
    'patternunits', 'patterncontentunits', 'patterntransform', 'font-family', 'font-size', 'font-weight',
    'text-anchor', 'dominant-baseline', 'dx', 'dy', 'visibility', 'display',
  ];

  /**
   * Longest SVG cleaned, in bytes: not under the maximum size of the uploads of the custom pictos (10M,
   * austral_entity_file.yaml). ItemAdmin refuses a longer SVG when the project allows bigger files.
   */
  public const int MAX_LENGTH = 10 * 1024 * 1024;

  /**
   * @var HtmlSanitizer|null
   */
  private ?HtmlSanitizer $sanitizer = null;

  /**
   * SvgSanitizer constructor
   *
   * @param CacheInterface $cache cache.system
   */
  public function __construct(private readonly CacheInterface $cache)
  {
  }

  /**
   * sanitizeFile
   * The SVG of a file, cleaned, from the cache when the file did not change.
   *
   * @param string $path
   *
   * @return string|null null when the file cannot be read, is longer than MAX_LENGTH or has no SVG once cleaned
   */
  public function sanitizeFile(string $path): ?string
  {
    $modified = is_file($path) ? filemtime($path) : false;
    $size = false !== $modified ? filesize($path) : false;
    if (false === $size || $size > self::MAX_LENGTH)
    {
      return null;
    }
    $key = 'austral_graphic_items.svg.'.md5($path.'|'.$modified.'|'.$size);
    /** @var string $svg */
    $svg = $this->cache->get($key, function () use ($path): string {
      $content = file_get_contents($path);

      return false !== $content ? $this->sanitize($content) : '';
    });

    return str_contains($svg, '<svg') ? $svg : null;
  }

  /**
   * sanitize
   *
   * @param string $svg
   *
   * @return string The SVG cleaned, "" when nothing is kept or when it is longer than MAX_LENGTH
   */
  public function sanitize(string $svg): string
  {
    // symfony/html-sanitizer would cut it
    return \strlen($svg) <= self::MAX_LENGTH ? trim($this->sanitizer()->sanitize($svg)) : '';
  }

  /**
   * sanitizer
   *
   * @return HtmlSanitizer
   */
  private function sanitizer(): HtmlSanitizer
  {
    if (null === $this->sanitizer)
    {
      // The references to a fragment (#id) are relative URLs; SvgAttributeSanitizer refuses the other ones
      $config = new HtmlSanitizerConfig()
        ->allowRelativeMedias()
        ->allowRelativeLinks()
        ->withAttributeSanitizer(new SvgAttributeSanitizer())
        ->withMaxInputLength(self::MAX_LENGTH);
      foreach (self::ELEMENTS as $element)
      {
        $config = $config->allowElement($element, self::ATTRIBUTES);
      }
      $this->sanitizer = new HtmlSanitizer($config);
    }

    return $this->sanitizer;
  }
}
