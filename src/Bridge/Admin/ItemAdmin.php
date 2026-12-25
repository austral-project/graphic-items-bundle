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

namespace Austral\GraphicItemsBundle\Bridge\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\Contracts\Entity\EntityInterface;
use Austral\FormBundle\Field\EntityField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Field\UploadField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\EntityManager\ItemEntityManager;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Austral Item Admin.
 *
 * Module config/graphic-item: the custom pictos, by position of their category then by name. An item without key
 * gets its name as key when it is saved, followed by "-2", "-3"... when another item has it; it is named
 * custom/<keyname>. The key is shown to a root user only, in the fieldset devConfig (as in domain-bundle): a key typed
 * that another item has is refused.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ItemAdmin extends Admin
{
  /**
   * ItemAdmin constructor
   *
   * @param AuthorizationCheckerInterface $authorizationChecker
   * @param class-string                  $itemCategoryClass    class of the categories (austral.entity.graphic_items.item_category.class)
   */
  public function __construct(
    private readonly AuthorizationCheckerInterface $authorizationChecker,
    private readonly string $itemCategoryClass,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function getEvents(): array
  {
    return [AdminEvents::FORM_SAVE_BEFORE => 'formSaveBefore'];
  }

  /**
   * {@inheritDoc}
   */
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST) || $event->is(QueryAdminEvent::CONTEXT_EXPORT))
    {
      $alias = $event->getRootAlias();
      $event->getQueryBuilder()
        ->leftJoin("{$alias}.category", 'category')
        ->orderBy('category.position', 'ASC')
        ->addOrderBy("{$alias}.name", 'ASC');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new GraphicItemColumn('picto', [
        'label' => 'fields.graphicItem.entitled',
        'getter' => static fn (ItemInterface $item): ?string => $item->getKeyname() ? CustomPictoSource::NAME."/{$item->getKeyname()}" : null,
      ]))
      ->add(new ValueColumn('name'))
      ->add(new ValueColumn('category'))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $isRoot = $this->isRoot();
    $item = $event->getObject();
    // The key before the form: the items that already have the same key are still saved, until their key is changed
    $keyname = $item instanceof ItemInterface ? $item->getKeyname() : null;
    $mapper->addDevFieldset()
      ->setVisible($isRoot)
      ->add(TextField::create('keyname', [
        'visible' => $isRoot,
        'auto_constraints' => false,
        'form_options' => ['empty_data' => ''],
        'constraints' => [new Callback(fn (mixed $value, ExecutionContextInterface $context) => $this->validateKeyname($context, $event, $keyname))],
      ]));

    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(EntityField::create('category', $this->itemCategoryClass));

    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('name'))
      // entity-file-bundle adds the modal of the editor of the file, with the name of the file (pictoReelname) and
      // its alternative text (pictoAlt): virtualNameField and altField of Item::$picto
      ->add(UploadField::create('picto', ['constraints' => [new Callback($this->validateSvgSize(...))]]));
  }

  /**
   * formSaveBefore
   * An item without key gets its name as key (Item::setKeyname() turns it into a key), or the first free one.
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function formSaveBefore(FormAdminEvent $event): void
  {
    $item = $event->getObject();
    if (!$item instanceof ItemInterface || $item->getKeyname())
    {
      return;
    }
    $keyname = $item->setKeyname($item->getName())->getKeyname();
    $items = $event->getModule()->getEntityManager();
    if ($items instanceof ItemEntityManager && $item instanceof EntityInterface && $keyname)
    {
      $item->setKeyname($items->freeKeyname($keyname, $item->getId()));
    }
  }

  /**
   * validateKeyname
   * A key belongs to one item: the form is mapped before the validation, the item has the key typed. Without key, the
   * item gets a free one when it is saved.
   *
   * @param ExecutionContextInterface $context
   * @param FormAdminEvent            $event
   * @param string|null               $keyname the key of the item before the form
   *
   * @return void
   */
  private function validateKeyname(ExecutionContextInterface $context, FormAdminEvent $event, ?string $keyname): void
  {
    $item = $event->getObject();
    if (!$item instanceof ItemInterface || !$item->getKeyname() || $item->getKeyname() === $keyname)
    {
      return;
    }
    $items = $event->getModule()->getEntityManager();
    if ($items instanceof ItemEntityManager && $item instanceof EntityInterface && $items->isKeynameUsed($item->getKeyname(), $item->getId()))
    {
      $context->buildViolation('graphic-item.keyname.used')->setParameter('{{ keyname }}', $item->getKeyname())->addViolation();
    }
  }

  /**
   * validateSvgSize
   * An SVG longer than the ones SvgSanitizer cleans would never be shown, whatever the maximum size of the uploads of
   * the project.
   *
   * @param mixed                     $file
   * @param ExecutionContextInterface $context
   *
   * @return void
   */
  private function validateSvgSize(mixed $file, ExecutionContextInterface $context): void
  {
    if ($file instanceof File && $file->getSize() > SvgSanitizer::MAX_LENGTH && str_contains((string) $file->getMimeType(), 'svg'))
    {
      $context->buildViolation('graphic-item.picto.svg_size')->setParameter('{{ limit }}', (string) intdiv(SvgSanitizer::MAX_LENGTH, 1024 * 1024))->addViolation();
    }
  }

  /**
   * isRoot
   * The key is shown and edited by a root user only (fieldset devConfig), as in domain-bundle.
   *
   * @return bool
   */
  private function isRoot(): bool
  {
    return $this->authorizationChecker->isGranted('ROLE_ROOT');
  }
}
