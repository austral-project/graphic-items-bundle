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
}
