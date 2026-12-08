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

namespace Austral\GraphicItemsBundle\Bridge\List;

use Austral\ListBundle\Column\TemplateColumn;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Graphic Item Column.
 *
 * The picto whose keyname (<library>/<name>) is the value of the column, rendered with Austral:GraphicItem.
 *
 *   $mapper->add(new GraphicItemColumn('picto'));
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class GraphicItemColumn extends TemplateColumn
{
  /**
   * Template of the cell.
   */
  public const string TEMPLATE = '@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig';

  /**
   * {@inheritDoc}
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('template', self::TEMPLATE);
  }
}
