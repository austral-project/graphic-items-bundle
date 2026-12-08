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

namespace Austral\GraphicItemsBundle\Source;

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Model\PictoGroup;

/**
 * Austral Picto Source Interface.
 *
 * A library of pictos: its pictos are named <name>/<name of the picto> (austral-picto/cog, simple-icons/facebook,
 * custom/<keyname>, <library>/<file>).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface PictoSourceInterface
{
  /**
   * getName
   * Name of the library, first part of the names of its pictos.
   *
   * @return string
   */
  public function getName(): string;

  /**
   * all
   *
   * @return array<string, Picto> the pictos by keyname
   */
  public function all(): array;

  /**
   * get
   *
   * @param string $keyname <name of the library>/<name of the picto>
   *
   * @return Picto|null
   */
  public function get(string $keyname): ?Picto;

  /**
   * groups
   * The groups of the selector of the admin: the library, or its categories.
   *
   * @return list<PictoGroup>
   */
  public function groups(): array;
}
