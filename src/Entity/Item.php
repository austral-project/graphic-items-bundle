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

namespace Austral\GraphicItemsBundle\Entity;

use Austral\Contracts\File\FileInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Austral\EntityFileBundle\Attribute as AustralFile;
use Austral\EntityFileBundle\Entity\Traits\EntityFileTrait;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Austral Item Entity.
 *
 * A custom picto: the file "picto" (rule graphic_items_picto of entity-file-bundle), named custom/<keyname>.
 *
 * @template T of object
 *
 * @extends Entity<T>
 *
 * @implements FileInterface<T>
 *
 * @use EntityFileTrait<T>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @abstract
 */
#[ORM\MappedSuperclass]
abstract class Item extends Entity implements ItemInterface, FileInterface
{
  /** @use EntityFileTrait<T> */
  use EntityFileTrait;

  use EntityTimestampableTrait;

  /**
   * @var string
   */
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  #[ORM\Id]
  protected string $id;

  /**
   * @var ItemCategoryInterface|null
   */
  #[ORM\ManyToOne(targetEntity: ItemCategoryInterface::class, inversedBy: 'items')]
  #[ORM\JoinColumn(name: 'item_category_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
  protected ?ItemCategoryInterface $category = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'name', type: 'string', length: 255, nullable: true)]
  protected ?string $name = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'keyname', type: 'string', length: 255, nullable: true)]
  protected ?string $keyname = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'picto', type: 'string', length: 255, nullable: true)]
  #[AustralFile\UploadParameters(configName: 'graphic_items_picto', virtualNameField: 'pictoReelname', altField: 'pictoAlt')]
  #[AustralFile\ImageSize(widthMin: 1, heightMin: 1)]
  protected ?string $picto = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'picto_reelname', type: 'string', length: 255, nullable: true)]
  protected ?string $pictoReelname = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'picto_alt', type: 'string', length: 255, nullable: true)]
  protected ?string $pictoAlt = null;

  /**
   * Item constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  /**
   * {@inheritDoc}
   */
  public function __toString(): string
  {
    return (string) $this->name;
  }

  /**
   * {@inheritDoc}
   */
  public function getCategory(): ?ItemCategoryInterface
  {
    return $this->category;
  }

  /**
   * {@inheritDoc}
   */
  public function setCategory(?ItemCategoryInterface $itemCategory): ItemInterface
  {
    $this->category = $itemCategory;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): ?string
  {
    return $this->name;
  }

  /**
   * {@inheritDoc}
   */
  public function setName(?string $name): ItemInterface
  {
    $this->name = $name;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getKeyname(): ?string
  {
    return $this->keyname;
  }

  /**
   * {@inheritDoc}
   */
  public function setKeyname(?string $keyname): ItemInterface
  {
    $this->keyname = null !== $keyname ? $this->keynameGenerator($keyname) : null;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getPicto(): ?string
  {
    return $this->picto;
  }

  /**
   * {@inheritDoc}
   */
  public function setPicto(?string $picto): ItemInterface
  {
    $this->picto = $picto;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getPictoReelname(): ?string
  {
    return $this->pictoReelname;
  }

  /**
   * {@inheritDoc}
   */
  public function setPictoReelname(?string $pictoReelname): ItemInterface
  {
    $this->pictoReelname = $pictoReelname;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getPictoAlt(): ?string
  {
    return $this->pictoAlt;
  }

  /**
   * {@inheritDoc}
   */
  public function setPictoAlt(?string $pictoAlt): ItemInterface
  {
    $this->pictoAlt = $pictoAlt;

    return $this;
  }
}
