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

namespace Austral\GraphicItemsBundle\Tests\Bridge\Form;

use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemType;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;

/**
 * The field of a picto (the form type GraphicItemType, its selector rendered by the form theme of the bundle) and the
 * column of the lists.
 */
final class GraphicItemFieldTest extends TestCase
{
  public function testTheFieldIsAGraphicItemType(): void
  {
    $field = GraphicItemField::create('picto');

    self::assertSame('picto', $field->getName());
    self::assertSame(GraphicItemType::class, $field->getSymfonyType());
    self::assertNull($field->getOption('after'), 'The selector is the widget of the type, no longer a slot after a hidden input.');
    self::assertSame(['autocomplete' => 'off'], $field->getOption('attr'));
    self::assertFileDoesNotExist(__DIR__.'/../../../templates/form/graphic-item-field/graphic-item-field.html.twig');
  }

  public function testTheOptionsOfTheApplicationAreKept(): void
  {
    $field = GraphicItemField::create('picto', ['attr' => ['data-test' => 'x'], 'after' => '<span>after</span>']);

    self::assertSame(['data-test' => 'x'], $field->getOption('attr'));
    self::assertSame('<span>after</span>', $field->getOption('after')['html'] ?? null, 'A slot after the selector given by the application.');
  }

  public function testTheTypeGivesTheTypeOfTheRow(): void
  {
    $type = new GraphicItemType();
    self::assertSame('graphic_item', $type->getBlockPrefix());
    self::assertSame(TextType::class, $type->getParent());

    $view = Forms::createFormFactory()->createNamed('picto', GraphicItemType::class, 'austral-picto/cog')->createView();
    self::assertInstanceOf(FormView::class, $view);
    self::assertSame('picker', $view->vars['austral_type_field'], 'The row of the design system: field-row-picker.');
    self::assertSame(['form', 'text', 'graphic_item', '_picto'], $view->vars['block_prefixes']);
    self::assertSame('austral-picto/cog', $view->vars['value']);
  }

  public function testTheColumnShowsThePictoOfItsValue(): void
  {
    $column = new GraphicItemColumn('picto');

    self::assertSame(GraphicItemColumn::TEMPLATE, $column->getOption('template'));
    self::assertSame('template', $column->getWidget());
    self::assertFileExists(__DIR__.'/../../../templates/list/graphic-item-column/graphic-item-column.html.twig');
    self::assertStringStartsWith('@AustralGraphicItems/list/graphic-item-column/', GraphicItemColumn::TEMPLATE);
  }
}
