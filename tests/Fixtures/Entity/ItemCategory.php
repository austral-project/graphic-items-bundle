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

namespace Austral\GraphicItemsBundle\Tests\Fixtures\Entity;

use Austral\GraphicItemsBundle\Entity\ItemCategory as BaseItemCategory;
use Austral\GraphicItemsBundle\Repository\ItemCategoryRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * The entity ItemCategory of the tests: the same attributes as the skeleton given to the applications.
 *
 * @extends BaseItemCategory<object>
 */
#[ORM\Table(name: 'austral_graphic_items_item_category')]
#[ORM\Entity(repositoryClass: ItemCategoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
class ItemCategory extends BaseItemCategory
{
}
