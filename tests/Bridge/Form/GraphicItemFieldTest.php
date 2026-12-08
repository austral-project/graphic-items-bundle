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
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;

/**
 * The field of a picto (a hidden input and its selector) and the column of the lists.
 */
final class GraphicItemFieldTest extends TestCase
{
  public function testTheFieldIsAHiddenInputWithItsSelectorAfter(): void
  {
    $field = GraphicItemField::create('picto');

    self::assertSame('picto', $field->getName());
    self::assertSame(HiddenType::class, $field->getSymfonyType());
    self::assertSame(GraphicItemField::TEMPLATE, $field->getOption('after')['template'] ?? null);
    self::assertSame(['autocomplete' => 'off'], $field->getOption('attr'));
    self::assertFileExists(__DIR__.'/../../../templates/form/graphic-item-field/graphic-item-field.html.twig');
    self::assertStringStartsWith('@AustralGraphicItems/form/graphic-item-field/', GraphicItemField::TEMPLATE);
  }

  public function testTheOptionsOfTheApplicationAreKept(): void
  {
    $field = GraphicItemField::create('picto', ['attr' => ['data-test' => 'x']]);

    self::assertSame(['data-test' => 'x'], $field->getOption('attr'));
    self::assertSame(GraphicItemField::TEMPLATE, $field->getOption('after')['template'] ?? null);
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
