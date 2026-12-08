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
}
