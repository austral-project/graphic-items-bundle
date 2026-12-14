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
 * Austral Picto Source.
 *
 * The pictos of the component Austral:Picto of design-bundle: the SVG files of the sub-folder "austral-picto" of
 * every folder of the parameter austral_design.picto (the folders of the project first, then assets/svg of
 * design-bundle; the first file found wins, as for Austral:Picto). Named austral-picto/<file>.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AustralPictoSource extends AbstractFilePictoSource
{
  /**
   * Name of the library and of its folder in the folders of austral_design.picto.
   */
  public const string NAME = 'austral-picto';

  /**
   * @var list<string>
   */
  private readonly array $folders;

  /**
   * AustralPictoSource constructor
   *
   * @param array{path: list<string>, formats: list<string>, default: string} $pictoParameters austral_design.picto
   * @param CacheInterface                                                    $cache           cache.system
   */
  public function __construct(array $pictoParameters, CacheInterface $cache)
  {
    parent::__construct($cache);
    $this->folders = $pictoParameters['path'];
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return self::NAME;
  }

  /**
   * {@inheritDoc}
   */
  protected function getGroupLabel(): string
  {
    return 'graphic-item.type.austral-picto';
  }

  /**
   * {@inheritDoc}
   */
  protected function isGroupLabelTranslated(): bool
  {
    return true;
  }

  /**
   * {@inheritDoc}
   */
  public function getCacheKey(): string
  {
    return 'austral_graphic_items.austral_picto.'.md5(implode('|', $this->folders));
  }

  /**
   * {@inheritDoc}
   */
  protected function scan(): array
  {
    $pictos = [];
    foreach ($this->folders as $folder)
    {
      foreach ($this->svgFiles($folder.'/'.self::NAME) as $name => $path)
      {
        $keyname = self::NAME."/{$name}";
        // The first folder that has the file wins: a picto of the project replaces the one of design-bundle
        $pictos[$keyname] ??= $this->svgPicto($keyname, self::NAME, $name, $path);
      }
    }
    ksort($pictos, \SORT_NATURAL | \SORT_FLAG_CASE);

    return $pictos;
  }
}
