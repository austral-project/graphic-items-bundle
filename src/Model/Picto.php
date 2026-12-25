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

namespace Austral\GraphicItemsBundle\Model;

/**
 * Austral Picto.
 *
 * A picto of a source: its name <library>/<name> (keyname), its file (path) and its presentation. The content of the
 * file is read when the picto is rendered, never kept: the lists of the sources are cached as arrays (toArray()). The
 * alternative text is the one of a custom picto, never cached: it is not in these arrays.
 *
 * @phpstan-type PictoArray array{keyname: ?string, category: ?string, keynameReal: ?string, title: ?string, hexa: ?string, path: ?string, isSVG: bool, viewBox: string}
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class Picto
{
  /**
   * @var string|null
   */
  protected ?string $category = null;

  /**
   * @var string|null
   */
  protected ?string $keyname = null;

  /**
   * @var string|null
   */
  protected ?string $keynameReal = null;

  /**
   * @var string|null
   */
  protected ?string $title = null;

  /**
   * @var string|null
   */
  protected ?string $alt = null;

  /**
   * @var string|null
   */
  protected ?string $hexa = null;

  /**
   * @var string|null
   */
  protected ?string $path = null;

  /**
   * @var bool
   */
  protected bool $isSVG = false;

  /**
   * @var string
   */
  protected string $viewBox = '';

  /**
   * create
   *
   * @param string|null $keyname
   *
   * @return Picto
   */
  public static function create(?string $keyname = null): Picto
  {
    return new self($keyname);
  }

  /**
   * isValidName
   * A name of a picto in its library is a segment of the route austral_graphic_items_icon: not empty, without "/",
   * not "." nor "..".
   *
   * @param string $name
   *
   * @return bool
   */
  public static function isValidName(string $name): bool
  {
    return '' !== $name && !str_contains($name, '/') && '.' !== $name && '..' !== $name;
  }

  /**
   * fromArray
   * The picto of an array of toArray() (cache of the sources).
   *
   * @param PictoArray $values
   *
   * @return Picto
   */
  public static function fromArray(array $values): Picto
  {
    return self::create($values['keyname'])
      ->setCategory($values['category'])
      ->setKeynameReal($values['keynameReal'])
      ->setTitle($values['title'])
      ->setHexa($values['hexa'])
      ->setPath($values['path'])
      ->setIsSVG($values['isSVG'])
      ->setViewBox($values['viewBox']);
  }

  /**
   * Picto constructor
   *
   * @param string|null $keyname
   */
  public function __construct(?string $keyname = null)
  {
    $this->keyname = $keyname;
  }

  /**
   * toArray
   * The values of the picto, kept in the cache of the sources.
   *
   * @return PictoArray
   */
  public function toArray(): array
  {
    return [
      'keyname' => $this->keyname,
      'category' => $this->category,
      'keynameReal' => $this->keynameReal,
      'title' => $this->title,
      'hexa' => $this->hexa,
      'path' => $this->path,
      'isSVG' => $this->isSVG,
      'viewBox' => $this->viewBox,
    ];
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
   * setCategory
   *
   * @param string|null $category
   *
   * @return $this
   */
  public function setCategory(?string $category): Picto
  {
    $this->category = $category;

    return $this;
  }

  /**
   * getKeyname
   *
   * @return string|null
   */
  public function getKeyname(): ?string
  {
    return $this->keyname;
  }

  /**
   * setKeyname
   *
   * @param string|null $keyname
   *
   * @return $this
   */
  public function setKeyname(?string $keyname): Picto
  {
    $this->keyname = $keyname;

    return $this;
  }

  /**
   * getKeynameReal
   *
   * @return string|null
   */
  public function getKeynameReal(): ?string
  {
    return $this->keynameReal;
  }

  /**
   * setKeynameReal
   *
   * @param string|null $keynameReal
   *
   * @return $this
   */
  public function setKeynameReal(?string $keynameReal): Picto
  {
    $this->keynameReal = $keynameReal;

    return $this;
  }

  /**
   * getTitle
   *
   * @return string|null
   */
  public function getTitle(): ?string
  {
    return $this->title;
  }

  /**
   * setTitle
   *
   * @param string|null $title
   *
   * @return $this
   */
  public function setTitle(?string $title): Picto
  {
    $this->title = $title;

    return $this;
  }

  /**
   * getAlt
   *
   * @return string|null
   */
  public function getAlt(): ?string
  {
    return $this->alt;
  }

  /**
   * setAlt
   *
   * @param string|null $alt
   *
   * @return $this
   */
  public function setAlt(?string $alt): Picto
  {
    $this->alt = $alt;

    return $this;
  }

  /**
   * getHexa
   *
   * @return string|null
   */
  public function getHexa(): ?string
  {
    return $this->hexa;
  }

  /**
   * setHexa
   *
   * @param string|null $hexa
   *
   * @return $this
   */
  public function setHexa(?string $hexa): Picto
  {
    $this->hexa = $hexa;

    return $this;
  }

  /**
   * getPath
   *
   * @return string|null
   */
  public function getPath(): ?string
  {
    return $this->path;
  }

  /**
   * setPath
   *
   * @param string|null $path
   *
   * @return $this
   */
  public function setPath(?string $path): Picto
  {
    $this->path = $path;

    return $this;
  }

  /**
   * getIsSVG
   *
   * @return bool
   */
  public function getIsSVG(): bool
  {
    return $this->isSVG;
  }

  /**
   * setIsSVG
   *
   * @param bool $isSVG
   *
   * @return $this
   */
  public function setIsSVG(bool $isSVG): Picto
  {
    $this->isSVG = $isSVG;

    return $this;
  }

  /**
   * getViewBox
   *
   * @return string
   */
  public function getViewBox(): string
  {
    return $this->viewBox;
  }

  /**
   * setViewBox
   *
   * @param string $viewBox
   *
   * @return $this
   */
  public function setViewBox(string $viewBox): Picto
  {
    $this->viewBox = $viewBox;

    return $this;
  }

  /**
   * searchValue
   * The words of the search of the selector: the name of the file and the title.
   *
   * @return string
   */
  public function searchValue(): string
  {
    return implode(' ', array_filter([$this->keynameReal, $this->title], static fn (?string $value): bool => null !== $value && '' !== $value));
  }
}
