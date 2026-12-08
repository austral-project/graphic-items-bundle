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
use Austral\FormBundle\Field\EntityField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Field\UploadField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Austral Item Admin.
 *
 * Module config/graphic-item: the custom pictos, by position of their category then by name. An item without key
 * gets its name as key when it is saved; it is named custom/<keyname>. The key is shown to a root user only, in the
 * fieldset devConfig (as in domain-bundle).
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
    $mapper->addFieldset('devConfig', 'fieldset.dev.config')
      ->setCollapse(true)
      ->setVisible($isRoot)
      ->add(TextField::create('keyname', ['visible' => $isRoot, 'auto_constraints' => false, 'form_options' => ['empty_data' => '']]));

    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(EntityField::create('category', $this->itemCategoryClass));

    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('name'))
      ->add(UploadField::create('picto'));

    // The modal of the editor of the file (added by entity-file-bundle with the same name): its alternative text
    // and the name of the file
    $mapper->addModal('popup-editor-picto', 'picto', [
      'button' => ['label' => 'actions.picture.edit', 'picto' => '', 'class' => 'button-action'],
      'modal' => ['template' => 'uploadEditor'],
    ])
      ->add(TextField::create('pictoAlt', ['label' => 'fields.alt.entitled']))
      ->add(TextField::create('pictoReelname', ['label' => 'fields.reelname.entitled']));
  }

  /**
   * formSaveBefore
   * An item without key gets its name as key (Item::setKeyname() turns it into a key).
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function formSaveBefore(FormAdminEvent $event): void
  {
    $item = $event->getObject();
    if ($item instanceof ItemInterface && !$item->getKeyname())
    {
      $item->setKeyname($item->getName());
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
