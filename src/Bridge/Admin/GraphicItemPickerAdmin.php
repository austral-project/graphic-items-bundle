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
use Austral\AdminBundle\Event\PageAdminEvent;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Symfony\Component\HttpFoundation\JsonResponse;
use Twig\Environment;

/**
 * Austral Graphic Item Picker Admin.
 *
 * Page module graphic-items-picker (not in the navigation): its page answers the modal of the selector of the pictos,
 * shared by every field GraphicItemField of a page and loaded on demand by the component graphic-item-picker of
 * assets/. JSON {status: "success", templateHtml}, the answer read by the Modal of design-bundle. The route is in the
 * firewall of the admin and needs the role of the module (ROLE_GRAPHIC_ITEMS_PICKER).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItemPickerAdmin extends Admin
{
  /**
   * Path of the module (austral_admin.yaml of the bridge).
   */
  public const string MODULE_PATH = 'graphic-items-picker';

  /**
   * Id of the shared modal.
   */
  public const string MODAL_ID = 'graphic-item-picker';

  /**
   * Template of the modal.
   */
  public const string TEMPLATE = '@AustralGraphicItems/admin/graphic-item-picker-modal/graphic-item-picker-modal.html.twig';

  /**
   * GraphicItemPickerAdmin constructor
   *
   * @param GraphicItemManagement $graphicItemManagement
   * @param Environment           $twig
   */
  public function __construct(
    private readonly GraphicItemManagement $graphicItemManagement,
    private readonly Environment $twig,
  ) {
  }

  /**
   * pictos
   * The modal of the pictos, by group.
   *
   * @param PageAdminEvent $event
   *
   * @return void
   */
  public function pictos(PageAdminEvent $event): void
  {
    $event->setResponse(new JsonResponse([
      'status' => 'success',
      'templateHtml' => $this->twig->render(self::TEMPLATE, [
        'modalId' => self::MODAL_ID,
        'groups' => $this->graphicItemManagement->getGroups(),
      ]),
    ]));
  }
}
