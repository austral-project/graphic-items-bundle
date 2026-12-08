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
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Austral ItemCategory Repository.
 *
 * @extends EntityRepository<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ItemCategoryRepository extends EntityRepository
{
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
    $category = $this->retrieveByKey('keyname', $keyname, $closure);

    return $category instanceof ItemCategoryInterface ? $category : null;
  }

  /**
   * {@inheritDoc}
   */
  public function selectAll(string $orderByAttribute = 'id', string $orderByType = 'ASC', ?callable $closure = null): array
  {
    // The items of the categories are loaded with them
    return parent::selectAll($orderByAttribute, $orderByType, function (QueryBuilder $queryBuilder) use ($closure): void {
      $queryBuilder->leftJoin('root.items', 'items')->addSelect('items');
      if ($closure instanceof \Closure)
      {
        $closure->call($this, $queryBuilder);
      }
    });
  }
}
