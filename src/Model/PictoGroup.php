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

namespace Austral\GraphicItemsBundle\Model;

/**
 * Austral Picto Group.
 *
 * A group of pictos in the selector of the admin: a source (austral-picto, simple-icons, a library) or a category
 * of the custom pictos.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class PictoGroup
{
  /**
   * PictoGroup constructor
   *
   * @param string               $key            unique among the groups (value of the choice of the selector)
   * @param string               $label          translation key (domain austral) when $translateLabel is true
   * @param bool                 $translateLabel
   * @param array<string, Picto> $pictos         the pictos of the group, by keyname
   */
  public function __construct(
    public string $key,
    public string $label,
    public bool $translateLabel,
    public array $pictos,
  ) {
  }
}
