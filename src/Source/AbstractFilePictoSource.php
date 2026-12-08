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

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Model\PictoGroup;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Service\ResetInterface;

use function Symfony\Component\String\u;

/**
 * Austral Abstract File Picto Source.
 *
 * A source of SVG files: the list of its files is read once, then kept in cache.system as arrays (cleared by
 * cache:clear). The content of a file is read when the picto is rendered.
 *
 * @phpstan-import-type PictoArray from Picto
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
abstract class AbstractFilePictoSource implements PictoSourceInterface, ResetInterface
{
  /**
   * @var array<string, PictoArray>|null The pictos of the cache, by keyname
   */
  private ?array $data = null;

  /**
   * @var array<string, Picto>|null
   */
  private ?array $pictos = null;

  /**
   * AbstractFilePictoSource constructor
   *
   * @param CacheInterface $cache cache.system
   */
  public function __construct(protected readonly CacheInterface $cache)
  {
  }

  /**
   * scan
   * Reads the files of the source (called when the cache is empty).
   *
   * @return array<string, PictoArray> the pictos by keyname
   */
  abstract protected function scan(): array;

  /**
   * getCacheKey
   * Key of the list in cache.system, changed with the folders read.
   *
   * @return string
   */
  abstract public function getCacheKey(): string;

  /**
   * {@inheritDoc}
   */
  public function all(): array
  {
    if (null === $this->pictos)
    {
      $this->pictos = [];
      foreach ($this->data() as $keyname => $values)
      {
        $this->pictos[$keyname] = Picto::fromArray($values);
      }
    }

    return $this->pictos;
  }

  /**
   * {@inheritDoc}
   */
  public function get(string $keyname): ?Picto
  {
    $values = $this->data()[$keyname] ?? null;

    return null !== $values ? Picto::fromArray($values) : null;
  }

  /**
   * {@inheritDoc}
   */
  public function groups(): array
  {
    $pictos = $this->all();

    return [] !== $pictos ? [new PictoGroup($this->getName(), $this->getGroupLabel(), $this->isGroupLabelTranslated(), $pictos)] : [];
  }

  /**
   * {@inheritDoc}
   */
  public function reset(): void
  {
    $this->data = null;
    $this->pictos = null;
  }

  /**
   * getGroupLabel
   * Label of the group of the source in the selector: the name of the library by default.
   *
   * @return string
   */
  protected function getGroupLabel(): string
  {
    return $this->getName();
  }

  /**
   * isGroupLabelTranslated
   *
   * @return bool
   */
  protected function isGroupLabelTranslated(): bool
  {
    return false;
  }

  /**
   * data
   *
   * @return array<string, PictoArray>
   */
  private function data(): array
  {
    if (null === $this->data)
    {
      /** @var array<string, PictoArray> $data */
      $data = $this->cache->get($this->getCacheKey(), fn (): array => $this->scan());
      $this->data = $data;
    }

    return $this->data;
  }

  /**
   * svgFiles
   * The SVG files of a folder (not its sub-folders) whose real path is in the folder, sorted by name.
   *
   * @param string $folder
   *
   * @return array<string, string> path of the file by name without ".svg"
   */
  protected static function svgFiles(string $folder): array
  {
    $files = [];
    if (!is_dir($folder))
    {
      return $files;
    }
    $realFolder = realpath($folder);
    if (false === $realFolder)
    {
      return $files;
    }
    foreach (scandir($folder) ?: [] as $filename)
    {
      $path = $folder.'/'.$filename;
      $name = substr($filename, 0, -4);
      // A link to a file outside the folder is ignored, as a name that cannot be a segment of the route of the pictos
      $realPath = realpath($path);
      if (str_ends_with($filename, '.svg') && is_file($path) && Picto::isValidName($name) && false !== $realPath && str_starts_with($realPath, $realFolder.\DIRECTORY_SEPARATOR))
      {
        $files[$name] = $path;
      }
    }
    ksort($files, \SORT_NATURAL | \SORT_FLAG_CASE);

    return $files;
  }

  /**
   * svgPicto
   * The values of the picto of an SVG file.
   *
   * @param string      $keyname  <name of the library>/<name of the picto>
   * @param string      $category
   * @param string      $name     name of the picto in its library
   * @param string      $path
   * @param string|null $title    the name of the file in title case by default
   * @param string|null $hexa     color of the brand (Simple Icons)
   *
   * @return PictoArray
   */
  protected static function svgPicto(string $keyname, string $category, string $name, string $path, ?string $title = null, ?string $hexa = null): array
  {
    return Picto::create($keyname)
      ->setCategory($category)
      ->setKeynameReal($name)
      ->setTitle($title ?? u($name)->replace('-', ' ')->title()->toString())
      ->setHexa($hexa)
      ->setPath($path)
      ->setIsSVG(true)
      ->setViewBox(self::viewBox($path))
      ->toArray();
  }

  /**
   * viewBox
   *
   * @param string $path
   *
   * @return string The viewBox of the root element of the SVG file, "" without
   */
  protected static function viewBox(string $path): string
  {
    $content = file_get_contents($path);
    if (false !== $content && 1 === preg_match('/<svg\b[^>]*\sviewBox="([^"]*)"/i', $content, $matches))
    {
      return $matches[1];
    }

    return '';
  }
}
