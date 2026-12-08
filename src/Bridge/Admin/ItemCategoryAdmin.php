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
use Austral\FormBundle\Field\TextField;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Austral ItemCategory Admin.
 *
 * Module config/graphic-item-category: the categories of the custom pictos, sorted by drag and drop (module
 * sortable, field "position"). A category without key gets its name as key when it is saved. The key is shown to a
 * root user only, in the fieldset devConfig (as in domain-bundle).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ItemCategoryAdmin extends Admin
{
  /**
   * ItemCategoryAdmin constructor
   *
   * @param AuthorizationCheckerInterface $authorizationChecker
   */
  public function __construct(private readonly AuthorizationCheckerInterface $authorizationChecker)
  {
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
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('name'))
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

    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('name'));
  }

  /**
   * formSaveBefore
   * A category without key gets its name as key (ItemCategory::setKeyname() turns it into a key).
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function formSaveBefore(FormAdminEvent $event): void
  {
    $category = $event->getObject();
    if ($category instanceof ItemCategoryInterface && !$category->getKeyname())
    {
      $category->setKeyname($category->getName());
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
