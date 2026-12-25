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
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Repository\ItemCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\QueryBuilder;

/**
 * Austral ItemCategory Entity Manager.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends EntityManager<object>
 */
class ItemCategoryEntityManager extends EntityManager
{
  /**
   * {@inheritDoc}
   */
  public function getRepository(?string $entity = null): ?ItemCategoryRepository
  {
    return $this->repository instanceof ItemCategoryRepository ? $this->repository : null;
  }

  /**
   * retrieveByKeyname
   *
   * @param string                              $keyname
   * @param (callable(QueryBuilder): void)|null $closure
   *
   * @return ItemCategoryInterface|null
   */
  public function retrieveByKeyname(string $keyname, ?callable $closure = null): ?ItemCategoryInterface
  {
    return $this->getRepository()?->retrieveByKeyname($keyname, $closure);
  }

  /**
   * delete
   * The items of a category deleted are kept, without category.
   *
   * @param EntityInterface<object> $object
   * @param bool                    $andFlush
   *
   * @return $this
   */
  public function delete(EntityInterface $object, bool $andFlush = true): self
  {
    if ($object instanceof ItemCategoryInterface)
    {
      foreach ($object->getItems()->toArray() as $item)
      {
        $object->removeItem($item);
      }
    }

    return parent::delete($object, $andFlush);
  }

  /**
   * duplicate
   * The copy of a category takes the last position, without the items: they stay in the category copied.
   *
   * @param EntityInterface<object> $sourceObject
   *
   * @return EntityInterface<object>
   */
  public function duplicate(EntityInterface $sourceObject): EntityInterface
  {
    $copy = parent::duplicate($sourceObject);
    if ($copy instanceof ItemCategoryInterface)
    {
      $copy->setPosition(-1)->setItems(new ArrayCollection());
    }

    return $copy;
  }
}
