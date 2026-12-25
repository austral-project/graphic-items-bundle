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
use Austral\GraphicItemsBundle\Model\PictoGroup;
use Austral\GraphicItemsBundle\Source\AbstractFilePictoSource;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Source\PictoSourceInterface;
use Austral\ToolsBundle\Services\Debug;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Austral Graphic Item Management.
 *
 * The pictos of every source, named <library>/<name>: austral-picto (design-bundle), simple-icons, the libraries of
 * austral_graphic_items.extend_libraries_picto and custom (the database). Public: austral.graphic_items.management.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class GraphicItemManagement
{
  /**
   * @var array<string, PictoSourceInterface>|null The sources of files by name, in the order of their priority
   */
  private ?array $fileSources = null;

  /**
   * GraphicItemManagement constructor
   *
   * @param iterable<PictoSourceInterface> $sources      the sources of files (tag austral.graphic_items.picto_source)
   * @param CustomPictoSource              $customSource
   * @param Debug                          $debug
   * @param CacheInterface                 $cache        cache.system, for the XML of the sprite
   */
  public function __construct(
    private readonly iterable $sources,
    private readonly CustomPictoSource $customSource,
    private readonly Debug $debug,
    private readonly CacheInterface $cache,
  ) {
  }

  /**
   * getSources
   * The sources by name: those of files, then the custom pictos.
   *
   * @return array<string, PictoSourceInterface>
   */
  public function getSources(): array
  {
    return $this->getFileSources() + [$this->customSource->getName() => $this->customSource];
  }

  /**
   * getPictos
   *
   * @return array<string, Picto> the pictos of every source by keyname
   */
  public function getPictos(): array
  {
    $this->debug->stopWatchStart('austral.graphic_items.pictos', 'austral.graphic_items');
    $pictos = [];
    foreach ($this->getSources() as $source)
    {
      $pictos += $source->all();
    }
    $this->debug->stopWatchStop('austral.graphic_items.pictos');

    return $pictos;
  }

  /**
   * getPicto
   *
   * @param string|null $keyname <library>/<name> (austral-picto/cog, simple-icons/facebook, custom/<keyname>)
   *
   * @return Picto|null
   */
  public function getPicto(?string $keyname): ?Picto
  {
    if (null === $keyname || !str_contains($keyname, '/'))
    {
      return null;
    }
    $source = $this->getSources()[strstr($keyname, '/', true)] ?? null;

    return $source?->get($keyname);
  }

  /**
   * getGroups
   * The groups of the selector of the admin: austral-picto, simple-icons, the libraries, the categories of the
   * custom pictos.
   *
   * @return list<PictoGroup>
   */
  public function getGroups(): array
  {
    $groups = [];
    foreach ($this->getSources() as $source)
    {
      array_push($groups, ...$source->groups());
    }

    return $groups;
  }

  /**
   * spriteSVG
   * The sprite of the pictos of files (not the custom pictos): a <g> by picto, its id being its keyname.
   *
   * @return SpriteSVG
   */
  public function spriteSVG(): SpriteSVG
  {
    $this->debug->stopWatchStart('austral.graphic_items.sprite', 'austral.graphic_items');
    $sprite = new SpriteSVG();
    foreach ($this->getFileSources() as $source)
    {
      foreach ($source->all() as $picto)
      {
        if (null !== $picto->getKeyname() && null !== $picto->getPath())
        {
          $sprite->add($picto->getKeyname(), $picto->getPath());
        }
      }
    }
    $this->debug->stopWatchStop('austral.graphic_items.sprite');

    return $sprite;
  }

  /**
   * getSpriteCacheKey
   * Key of the sprite in cache.system, derived from the keys of the lists of the sources of files: it changes with
   * their folders, not with their files (getSpriteVersion()).
   *
   * @return string
   */
  public function getSpriteCacheKey(): string
  {
    $keys = [];
    foreach ($this->getFileSources() as $name => $source)
    {
      $keys[] = $source instanceof AbstractFilePictoSource ? $source->getCacheKey() : $name;
    }

    return 'austral_graphic_items.sprite.'.md5(implode('|', $keys));
  }

  /**
   * getSpriteOutput
   * The XML of the sprite, built once then read from cache.system.
   *
   * @return string
   */
  public function getSpriteOutput(): string
  {
    /** @var string $output */
    $output = $this->cache->get($this->getSpriteCacheKey(), fn (): string => $this->spriteSVG()->output());

    return $output;
  }

  /**
   * getSpriteVersion
   * A hash of the XML of the sprite, computed once then read from cache.system: the ETag of the sprite.
   *
   * @return string
   */
  public function getSpriteVersion(): string
  {
    /** @var string $version */
    $version = $this->cache->get($this->getSpriteCacheKey().'.version', fn (): string => md5($this->getSpriteOutput()));

    return $version;
  }

  /**
   * getFileSources
   *
   * @return array<string, PictoSourceInterface>
   */
  private function getFileSources(): array
  {
    if (null === $this->fileSources)
    {
      $this->fileSources = [];
      foreach ($this->sources as $source)
      {
        $this->fileSources[$source->getName()] ??= $source;
      }
    }

    return $this->fileSources;
  }
}
