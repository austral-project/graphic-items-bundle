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

namespace Austral\GraphicItemsBundle\Source;

use Symfony\Contracts\Cache\CacheInterface;

/**
 * Austral Library Picto Source.
 *
 * A library of austral_graphic_items.extend_libraries_picto: the SVG files of its folder, named <library>/<file>.
 * One service by library (AustralGraphicItemsExtension).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class LibraryPictoSource extends AbstractFilePictoSource
{
  /**
   * LibraryPictoSource constructor
   *
   * @param string         $name  name of the library (key of extend_libraries_picto)
   * @param string         $path  folder of the SVG files
   * @param CacheInterface $cache cache.system
   */
  public function __construct(
    private readonly string $name,
    private readonly string $path,
    CacheInterface $cache,
  ) {
    parent::__construct($cache);
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * {@inheritDoc}
   */
  public function getCacheKey(): string
  {
    return 'austral_graphic_items.library.'.md5($this->name.'|'.$this->path);
  }

  /**
   * {@inheritDoc}
   */
  protected function scan(): array
  {
    $pictos = [];
    foreach ($this->svgFiles($this->path) as $name => $path)
    {
      $keyname = "{$this->name}/{$name}";
      $pictos[$keyname] = $this->svgPicto($keyname, $this->name, $name, $path);
    }

    return $pictos;
  }
}
