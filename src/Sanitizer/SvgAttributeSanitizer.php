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
 * url() only to fragments (url(#id)). A value with "javascript:", "expression(" or "@import" is removed.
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
    // Spaces and comments do not hide a scheme or a function
    $compact = strtolower((string) preg_replace('/\s+|\/\*.*?\*\//s', '', $value));
    if (str_contains($compact, 'javascript:') || str_contains($compact, 'expression(') || str_contains($compact, '@import'))
    {
      return null;
    }
    if (str_contains($compact, 'url(') && 1 === preg_match('/url\((?![\'"]?#)/', $compact))
    {
      return null;
    }

    return $value;
  }
}
