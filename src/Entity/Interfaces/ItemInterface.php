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

/**
 * Austral Item Interface.
 *
 * A custom picto: an uploaded file (SVG or image), named custom/<keyname>.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface ItemInterface
{
  /**
   * getCategory
   *
   * @return ItemCategoryInterface|null
   */
  public function getCategory(): ?ItemCategoryInterface;

  /**
   * setCategory
   *
   * @param ItemCategoryInterface|null $itemCategory
   *
   * @return ItemInterface
   */
  public function setCategory(?ItemCategoryInterface $itemCategory): ItemInterface;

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
   * @return ItemInterface
   */
  public function setName(?string $name): ItemInterface;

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
   * @return ItemInterface
   */
  public function setKeyname(?string $keyname): ItemInterface;

  /**
   * getPicto
   *
   * @return string|null
   */
  public function getPicto(): ?string;

  /**
   * setPicto
   *
   * @param string|null $picto
   *
   * @return ItemInterface
   */
  public function setPicto(?string $picto): ItemInterface;

  /**
   * getPictoReelname
   *
   * @return string|null
   */
  public function getPictoReelname(): ?string;

  /**
   * setPictoReelname
   *
   * @param string|null $pictoReelname
   *
   * @return ItemInterface
   */
  public function setPictoReelname(?string $pictoReelname): ItemInterface;

  /**
   * getPictoAlt
   *
   * @return string|null
   */
  public function getPictoAlt(): ?string;

  /**
   * setPictoAlt
   *
   * @param string|null $pictoAlt
   *
   * @return ItemInterface
   */
  public function setPictoAlt(?string $pictoAlt): ItemInterface;
}
