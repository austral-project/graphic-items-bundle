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

namespace Austral\GraphicItemsBundle\Bridge\Form;

use Austral\FormBundle\Field\Field;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Graphic Item Field.
 *
 * A picto of the graphic items (its keyname, <library>/<name>), chosen with the selector Austral:GraphicItemPicker:
 * the form type GraphicItemType, rendered by the form theme of the bundle in a row of the design system.
 *
 *   $mapper->add(GraphicItemField::create('picto'));
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItemField extends Field
{
  /**
   * @var class-string|null
   */
  protected ?string $symfonyType = GraphicItemType::class;

  /**
   * create
   *
   * @param string               $name
   * @param array<string, mixed> $options
   *
   * @return self
   */
  public static function create(string $name, array $options = []): self
  {
    return new self($name, $options);
  }

  /**
   * {@inheritDoc}
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('attr', ['autocomplete' => 'off']);
  }
}
