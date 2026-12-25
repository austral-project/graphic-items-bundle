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

namespace Austral\GraphicItemsBundle\Entity\Interfaces;

use Doctrine\Common\Collections\Collection;

/**
 * Austral ItemCategory Interface.
 *
 * A category of the custom pictos, sorted by its position.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface ItemCategoryInterface
{
  /**
   * getName
   *
   * @return string|null
   */
  public function getName(): ?string;

  /**
   * setName
   *
   * @param string|null $name
   *
   * @return ItemCategoryInterface
   */
  public function setName(?string $name): ItemCategoryInterface;

  /**
   * getKeyname
   *
   * @return string|null
   */
  public function getKeyname(): ?string;

  /**
   * setKeyname
   *
   * @param string|null $keyname
   *
   * @return ItemCategoryInterface
   */
  public function setKeyname(?string $keyname): ItemCategoryInterface;

  /**
   * getItems
   *
   * @return Collection<int, ItemInterface>
   */
  public function getItems(): Collection;

  /**
   * addItem
   *
   * @param ItemInterface $item
   *
   * @return ItemCategoryInterface
   */
  public function addItem(ItemInterface $item): ItemCategoryInterface;

  /**
   * removeItem
   *
   * @param ItemInterface $item
   *
   * @return ItemCategoryInterface
   */
  public function removeItem(ItemInterface $item): ItemCategoryInterface;

  /**
   * setItems
   *
   * @param Collection<int, ItemInterface> $items
   *
   * @return ItemCategoryInterface
   */
  public function setItems(Collection $items): ItemCategoryInterface;

  /**
   * @return int
   */
  public function getPosition(): int;

  /**
   * @param int $position -1 for the last position
   *
   * @return $this
   */
  public function setPosition(int $position): self;
}
