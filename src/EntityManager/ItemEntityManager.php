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

namespace Austral\GraphicItemsBundle\EntityManager;

use Austral\Contracts\Entity\EntityInterface;
use Austral\EntityBundle\EntityManager\EntityManager;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\Repository\ItemRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * Austral Item Entity Manager.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends EntityManager<object>
 */
class ItemEntityManager extends EntityManager
{
  /**
   * Length of the column of the key.
   */
  private const int KEYNAME_MAX_LENGTH = 255;

  /**
   * {@inheritDoc}
   */
  public function getRepository(?string $entity = null): ?ItemRepository
  {
    return $this->repository instanceof ItemRepository ? $this->repository : null;
  }

  /**
   * retrieveByKeyname
   *
   * @param string                              $keyname
   * @param (callable(QueryBuilder): void)|null $closure
   *
   * @return ItemInterface|null
   */
  public function retrieveByKeyname(string $keyname, ?callable $closure = null): ?ItemInterface
  {
    return $this->getRepository()?->retrieveByKeyname($keyname, $closure);
  }

  /**
   * isKeynameUsed
   *
   * @param string      $keyname  the key, already turned into a key
   * @param string|null $exceptId id of an item left out: the one being edited
   *
   * @return bool
   */
  public function isKeynameUsed(string $keyname, ?string $exceptId = null): bool
  {
    return $this->getRepository()?->isKeynameUsed($keyname, $exceptId) ?? false;
  }

  /**
   * freeKeyname
   *
   * @param string      $keyname  the key, already turned into a key
   * @param string|null $exceptId id of an item left out: the one being edited
   *
   * @return string the key given when no other item has it, else the first free one: "key-2", "key-3"...
   */
  public function freeKeyname(string $keyname, ?string $exceptId = null): string
  {
    $free = $keyname;
    for ($number = 2; '' !== $keyname && $this->isKeynameUsed($free, $exceptId); ++$number)
    {
      $free = substr($keyname, 0, self::KEYNAME_MAX_LENGTH - \strlen("-{$number}"))."-{$number}";
    }

    return $free;
  }

  /**
   * duplicate
   * The copy of an item gets a free key: a picto is found by its key (custom/<keyname>).
   *
   * @param EntityInterface<object> $sourceObject
   *
   * @return EntityInterface<object>
   */
  public function duplicate(EntityInterface $sourceObject): EntityInterface
  {
    $copy = parent::duplicate($sourceObject);
    if ($copy instanceof ItemInterface && $copy->getKeyname())
    {
      $copy->setKeyname($this->freeKeyname($copy->getKeyname()));
    }

    return $copy;
  }
}
