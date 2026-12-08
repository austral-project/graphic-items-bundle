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

/**
 * Austral Sprite SVG.
 *
 * A sprite of SVG files: each file is a <g> whose id is the keyname of the picto, its ids prefixed to stay unique
 * and the colors of its style attributes replaced by the default color.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class SpriteSVG
{
  /**
   * The URI of the SVG namespace.
   */
  public const string SVG_NS = 'http://www.w3.org/2000/svg';

  /**
   * Default color of the pictos of the sprite.
   */
  public const string DEFAULT_COLOR = '#a49d95';

  /**
   * Elements whose ids are prefixed.
   */
  private const array PREFIXED_TAGS = ['svg', 'path', 'clipPath', 'g', 'image', 'mask'];

  /**
   * Elements whose style is colored.
   */
  private const array FILLED_TAGS = ['svg', 'path', 'clipPath', 'g', 'rect'];

  /**
   * @var \DOMDocument
   */
  private \DOMDocument $document;

  /**
   * @var int Number of files added, for the prefix of their ids
   */
  private int $count = 0;

  /**
   * SpriteSVG constructor
   */
  public function __construct()
  {
    $this->document = new \DOMDocument();
    $this->document->formatOutput = true;
    $root = $this->document->createElementNS(self::SVG_NS, 'svg:svg');
    $this->document->appendChild($root);
    $root->setAttribute('xmlns', self::SVG_NS);
  }

  /**
   * add
   * Adds an SVG file to the sprite; a file that is not valid XML is ignored.
   *
   * @param string $keyname  id of the <g> of the file
   * @param string $filename
   * @param string $fill     color of the paths
   *
   * @return $this
   */
  public function add(string $keyname, string $filename, string $fill = self::DEFAULT_COLOR): self
  {
    $prefix = 'x'.$this->count++;
    $source = new \DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $source->load($filename, \LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $root = $source->documentElement;
    if (!$loaded || null === $root || null === $this->document->documentElement)
    {
      return $this;
    }

    foreach (self::PREFIXED_TAGS as $tag)
    {
      foreach ($source->getElementsByTagName($tag) as $element)
      {
        self::prefixId($element, $prefix);
      }
    }
    foreach (self::FILLED_TAGS as $tag)
    {
      foreach ($source->getElementsByTagName($tag) as $element)
      {
        $style = $element->getAttribute('style');
        $style = (string) preg_replace('/fill:#?[0-9A-Fa-f]+;/', "fill:{$fill};", $style);
        $style = (string) preg_replace('/stroke:#?[0-9A-Fa-f]+;/', "stroke:{$fill};", $style);
        $element->setAttribute('style', $style);
      }
    }

    $group = $this->document->createElementNS(self::SVG_NS, 'g');
    $this->document->documentElement->appendChild($group);
    $group->setAttribute('id', $keyname);
    foreach ($root->childNodes as $child)
    {
      if ($child instanceof \DOMElement && 'metadata' !== $child->tagName)
      {
        $group->appendChild($this->document->importNode($child, true));
      }
    }

    return $this;
  }

  /**
   * output
   *
   * @return string The XML of the sprite
   */
  public function output(): string
  {
    $this->document->normalizeDocument();

    return (string) $this->document->saveXML();
  }

  /**
   * prefixId
   * Makes the ids of an element unique: its id and its references (clip-path, mask) are prefixed.
   *
   * @param \DOMElement $element
   * @param string      $prefix
   *
   * @return void
   */
  private static function prefixId(\DOMElement $element, string $prefix): void
  {
    if ($element->hasAttribute('id'))
    {
      $element->setAttribute('id', $prefix.$element->getAttribute('id'));
    }
    foreach (['clip-path', 'mask'] as $attribute)
    {
      if ($element->hasAttribute($attribute))
      {
        $element->setAttribute($attribute, str_replace('url(#', 'url(#'.$prefix, $element->getAttribute($attribute)));
      }
    }
  }
}
