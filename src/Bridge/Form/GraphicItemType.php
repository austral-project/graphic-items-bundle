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

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/**
 * Austral Graphic Item Type.
 *
 * The keyname of a picto (<library>/<name>), chosen with the field Austral:Form:Fields:Picto of design-bundle: its
 * widget is the block graphic_item_widget of the form theme @AustralGraphicItems/form/graphic-item-theme.html.twig
 * (the hidden input of the value in the field). Its row is a row of the design system of type picker (variable
 * austral_type_field of the view, class field-row-picker, styled with Austral:Form:Fields:Picker, the base of the
 * field of a picto).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends AbstractType<string|null>
 */
final class GraphicItemType extends AbstractType
{
  /**
   * Type of the row of the field in the form theme of design-bundle (class field-row-<type>).
   */
  public const string TYPE_FIELD = 'picker';

  /**
   * buildView
   *
   * @param FormView             $view
   * @param FormInterface<mixed> $form
   * @param array<string, mixed> $options
   *
   * @return void
   */
  public function buildView(FormView $view, FormInterface $form, array $options): void
  {
    $view->vars['austral_type_field'] = self::TYPE_FIELD;
  }

  /**
   * getParent
   *
   * @return string
   */
  public function getParent(): string
  {
    return TextType::class;
  }

  /**
   * getBlockPrefix
   *
   * @return string
   */
  public function getBlockPrefix(): string
  {
    return 'graphic_item';
  }
}
