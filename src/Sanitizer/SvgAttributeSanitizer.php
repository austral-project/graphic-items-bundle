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

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Austral SVG Attribute Sanitizer.
 *
 * The references of an SVG stay inside the SVG: href and xlink:href only to a fragment ("#id"), and a value with
 * url() only to fragments (url(#id)). A value with "javascript:", "expression(", "@import", a function that loads an
 * image (image-set()...), or an escape ("\") or a comment of CSS, which can hide them, is removed. An attribute style
 * keeps only the properties that draw an SVG (STYLE_PROPERTIES): nothing that places the picto over the page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class SvgAttributeSanitizer implements AttributeSanitizerInterface
{
  /**
   * Attributes of a reference.
   */
  private const array REFERENCE_ATTRIBUTES = ['href', 'xlink:href'];

  /**
   * Contents that remove a value, in lower case without space.
   */
  private const array REFUSED_CONTENTS = ['\\', '/*', 'javascript:', 'expression(', '@import', 'image(', 'image-set(', 'cross-fade(', 'src('];

  /**
   * Properties kept in an attribute style: the drawing of SVG and its texts, as written by Illustrator, Figma or
   * Inkscape.
   */
  private const array STYLE_PROPERTIES = [
    'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
    'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'color', 'stop-color',
    'stop-opacity', 'clip-path', 'clip-rule', 'mask', 'mask-type', 'filter', 'paint-order', 'vector-effect', 'marker',
    'marker-start', 'marker-mid', 'marker-end', 'mix-blend-mode', 'isolation', 'enable-background', 'shape-rendering',
    'text-rendering', 'image-rendering', 'color-rendering', 'color-interpolation', 'color-interpolation-filters',
    'display', 'visibility', 'transform', 'transform-origin', 'transform-box', 'd', 'x', 'y', 'cx', 'cy', 'r', 'rx',
    'ry', 'width', 'height', 'font', 'font-family', 'font-size', 'font-style', 'font-weight', 'font-stretch',
    'font-variant', 'letter-spacing', 'word-spacing', 'line-height', 'text-anchor', 'text-align', 'text-decoration',
    'text-transform', 'white-space', 'writing-mode', 'direction', 'dominant-baseline', 'alignment-baseline',
    'baseline-shift',
  ];

  /**
   * {@inheritDoc}
   */
  public function getSupportedElements(): ?array
  {
    return null;
  }

  /**
   * {@inheritDoc}
   */
  public function getSupportedAttributes(): ?array
  {
    return null;
  }

  /**
   * {@inheritDoc}
   */
  public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
  {
    if (\in_array($attribute, self::REFERENCE_ATTRIBUTES, true))
    {
      return str_starts_with(trim($value), '#') ? $value : null;
    }
    // Spaces do not hide a scheme or a function
    $compact = strtolower((string) preg_replace('/\s+/', '', $value));
    foreach (self::REFUSED_CONTENTS as $content)
    {
      if (str_contains($compact, $content))
      {
        return null;
      }
    }
    if (str_contains($compact, 'url(') && 1 === preg_match('/url\((?![\'"]?#)/', $compact))
    {
      return null;
    }

    return 'style' === $attribute ? $this->sanitizeStyle($value) : $value;
  }

  /**
   * sanitizeStyle
   * The declarations of an attribute style whose property is one of STYLE_PROPERTIES.
   *
   * @param string $style
   *
   * @return string|null null when no declaration is kept
   */
  private function sanitizeStyle(string $style): ?string
  {
    $declarations = array_filter(explode(';', $style), static fn (string $declaration): bool => str_contains($declaration, ':')
      && \in_array(strtolower(trim((string) strstr($declaration, ':', true))), self::STYLE_PROPERTIES, true));

    return [] !== $declarations ? trim(implode(';', $declarations)) : null;
  }
}
