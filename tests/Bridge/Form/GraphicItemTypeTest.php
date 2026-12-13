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
use Austral\GraphicItemsBundle\DependencyInjection\AustralGraphicItemsExtension;
use Austral\GraphicItemsBundle\Tests\Fixtures\RenderKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Twig\Environment;

/**
 * The field of a picto in a form (GraphicItemField, form type GraphicItemType), rendered with the form theme of
 * design-bundle and the one of the bundle: a normal row of the design system of type picker, its widget the field
 * Austral:Form:Fields:Picto of design-bundle with the hidden input of the keyname; the keyname is submitted.
 */
final class GraphicItemTypeTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return RenderKernel::class;
  }

  protected function tearDown(): void
  {
    parent::tearDown();
    restore_exception_handler();
  }

  public function testTheFieldIsARowWithTheFieldOfAPictoOfDesignBundle(): void
  {
    $xpath = $this->render($this->form('simple-icons/github'));

    $row = '//ul/li[contains(concat(" ", @class, " "), " field-row ")][contains(concat(" ", @class, " "), " field-row-picker ")][contains(concat(" ", @class, " "), " field-row-picto ")]';
    self::assertSame(1, $xpath->query($row)->length, 'A row of the design system, of type picker.');
    self::assertSame('Picto', trim($xpath->evaluate('string('.$row.'//label[@for="form_picto"])')), 'With its label.');
    $field = $row.'//div[contains(concat(" ", @class, " "), " picker ")][contains(concat(" ", @class, " "), " appearance-box ")][contains(concat(" ", @class, " "), " picto-field ")][@data-picto-field]';
    self::assertSame(1, $xpath->query($field)->length, 'The field Austral:Form:Fields:Picto of design-bundle.');
    $input = $field.'/input[@type="hidden"][@data-picker-input]';
    self::assertSame('form_picto', $xpath->evaluate('string('.$input.'/@id)'));
    self::assertSame('form[picto]', $xpath->evaluate('string('.$input.'/@name)'));
    self::assertSame('simple-icons/github', $xpath->evaluate('string('.$input.'/@value)'));
    self::assertSame('off', $xpath->evaluate('string('.$input.'/@autocomplete)'), 'The attr of the field on the input.');
    self::assertSame(1, $xpath->query('//input[not(ancestor::template)]')->length, 'Only the hidden input: no text input.');
    $box = $field.'/button[@data-picker-choose][not(@disabled)]';
    self::assertSame(1, $xpath->query($box)->length, 'The box is the button "choose".');
    self::assertSame(1, $xpath->query($box.'/*[@data-picker-preview]//svg[contains(@class, "category-simple-icons")]')->length, 'The picto chosen in the preview, given by the provider of the bundle.');
    self::assertSame(0, $xpath->query($field.'//*[@data-picker-clear]')->length, 'The picto is deleted in the selector.');
    self::assertSame(1, $xpath->query('//template[@data-picto-selector-template]')->length, 'The selector of the pictos.');
  }

  public function testWithoutValue(): void
  {
    $xpath = $this->render($this->form(null));

    $field = '//li[contains(@class, "field-row-picker")]//div[contains(@class, "picto-field")]';
    self::assertSame('', $xpath->evaluate('string('.$field.'/input[@data-picker-input]/@value)'));
    self::assertSame(0, $xpath->query($field.'//*[@data-picker-preview]/*')->length);
    self::assertSame('Select picto', trim($xpath->evaluate('string('.$field.'//*[contains(@class, "picker-empty-label")])')), 'The label "choose" of the empty box.');
  }

  public function testTheKeynameIsSubmitted(): void
  {
    $form = $this->form('austral-picto/cog');
    $form->submit(['picto' => 'simple-icons/github']);

    self::assertTrue($form->isSynchronized());
    self::assertSame(['picto' => 'simple-icons/github'], $form->getData());
  }

  /**
   * The form of a GraphicItemField, as form-bundle adds it (its type and its Symfony options).
   *
   * @return FormInterface<mixed>
   */
  private function form(?string $value): FormInterface
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $field = GraphicItemField::create('picto', ['label' => 'Picto', 'required' => false]);
    $symfonyType = $field->getSymfonyType();
    self::assertNotNull($symfonyType);

    return $factory->createBuilder(FormType::class, ['picto' => $value])
      ->add('picto', $symfonyType, $field->getSymfonyOptions())
      ->getForm();
  }

  /**
   * The row of the field with the form themes of design-bundle and of the bundle; the variable "austral" of
   * form-bundle (its presentation) given here, as its type extension does.
   *
   * @param FormInterface<mixed> $form
   */
  private function render(FormInterface $form): \DOMXPath
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' '".AustralGraphicItemsExtension::FORM_THEME."' %}<ul>{{ form_row(form.picto, {austral: austral}) }}</ul>")
      ->render(['form' => $form->createView(), 'austral' => GraphicItemField::create('picto')->getPresentation()]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
