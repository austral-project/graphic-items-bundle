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

use Austral\EntityBundle\Entity\Entity;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Ramsey\Uuid\Uuid;

/**
 * Austral ItemCategory Entity.
 *
 * A category of the custom pictos, sorted by its position (Gedmo Sortable, module sortable of the admin). Its items are
 * kept without category when it is deleted (ItemCategoryEntityManager::delete(), ON DELETE SET NULL).
 *
 * @template T of object
 *
 * @extends Entity<T>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @abstract
 */
#[ORM\MappedSuperclass]
abstract class ItemCategory extends Entity implements ItemCategoryInterface
{
  use EntityTimestampableTrait;

  /**
   * @var string
   */
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  #[ORM\Id]
  protected string $id;

  /**
   * @var Collection<int, ItemInterface>
   */
  #[ORM\OneToMany(targetEntity: ItemInterface::class, mappedBy: 'category', cascade: ['persist'])]
  protected Collection $items;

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
   * -1: the last position, given by SortablePosition when the category is inserted.
   *
   * @var int
   */
  #[Gedmo\SortablePosition]
  #[ORM\Column(name: 'position', type: 'integer', nullable: false, options: ['default' => 1])]
  protected int $position = -1;

  /**
   * ItemCategory constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->items = new ArrayCollection();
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
  public function getItems(): Collection
  {
    return $this->items;
  }

  /**
   * {@inheritDoc}
   */
  public function addItem(ItemInterface $item): ItemCategoryInterface
  {
    if (!$this->items->contains($item))
    {
      $item->setCategory($this);
      $this->items->add($item);
    }

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function removeItem(ItemInterface $item): ItemCategoryInterface
  {
    if ($this->items->contains($item))
    {
      $item->setCategory(null);
      $this->items->removeElement($item);
    }

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function setItems(Collection $items): ItemCategoryInterface
  {
    $this->items = $items;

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
  public function setName(?string $name): ItemCategoryInterface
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
  public function setKeyname(?string $keyname): ItemCategoryInterface
  {
    $this->keyname = null !== $keyname ? $this->keynameGenerator($keyname) : null;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getPosition(): int
  {
    return $this->position;
  }

  /**
   * {@inheritDoc}
   */
  public function setPosition(int $position): ItemCategoryInterface
  {
    $this->position = $position;

    return $this;
  }
}
