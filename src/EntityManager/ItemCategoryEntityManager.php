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

use Austral\EntityBundle\EntityManager\EntityManager;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Repository\ItemCategoryRepository;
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
}
