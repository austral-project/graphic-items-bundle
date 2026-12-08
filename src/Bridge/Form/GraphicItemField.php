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
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Graphic Item Field.
 *
 * A picto of the graphic items (its keyname, <library>/<name>) in a hidden input, chosen with the selector
 * Austral:GraphicItemPicker rendered after the input (option "after" of form-bundle).
 *
 *   $mapper->add(GraphicItemField::create('picto'));
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItemField extends Field
{
  /**
   * Template of the selector, rendered after the input.
   */
  public const string TEMPLATE = '@AustralGraphicItems/form/graphic-item-field/graphic-item-field.html.twig';

  /**
   * @var class-string|null
   */
  protected ?string $symfonyType = HiddenType::class;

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
    $resolver->setDefault('after', ['template' => self::TEMPLATE]);
  }
}
