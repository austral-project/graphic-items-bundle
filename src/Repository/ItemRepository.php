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

namespace Austral\GraphicItemsBundle\Repository;

use Austral\EntityBundle\Repository\EntityRepository;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Austral Item Repository.
 *
 * @extends EntityRepository<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ItemRepository extends EntityRepository
{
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
    $item = $this->retrieveByKey('keyname', $keyname, $closure);

    return $item instanceof ItemInterface ? $item : null;
  }

  /**
   * isKeynameUsed
   * An item has this key, in the same query as retrieveByKeyname() (queryBuilderExtends()).
   *
   * @param string      $keyname
   * @param string|null $exceptId id of an item left out: the one being edited
   *
   * @return bool
   */
  public function isKeynameUsed(string $keyname, ?string $exceptId = null): bool
  {
    $queryBuilder = $this->createQueryBuilder('root')
      ->where('root.keyname = :keyname')
      ->setParameter('keyname', $keyname);
    $queryBuilder = $this->queryBuilderExtends('retrieve-by-key', $queryBuilder);
    if (null !== $exceptId)
    {
      $queryBuilder->andWhere('root.id != :exceptId')->setParameter('exceptId', $exceptId);
    }

    return [] !== $queryBuilder->select('root.id')->setMaxResults(1)->getQuery()->getScalarResult();
  }
}
