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

use Austral\AdminBundle\Module\ModuleAction;
use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\AdminBundle\Routing\AdminUrlGenerator;
use Austral\AdminBundle\Security\ModuleAccess;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral:GraphicItemPicker.
 *
 * The selector of a picto of the field GraphicItemField: the picto chosen and the buttons "choose" and "delete". The
 * modal of the pictos is shared by the fields of the page: the component graphic-item-picker of assets/ loads it on
 * demand from the page module graphic-items-picker of the admin (GraphicItemPickerAdmin), then writes the keyname
 * chosen in the input of the field. Without that module (module disabled, route renamed) or without its role
 * (ROLE_GRAPHIC_ITEMS_PICKER), the button "choose" is disabled. Bridge of admin-bundle (config/bridge/admin.yaml).
 *
 *   <twig:Austral:GraphicItemPicker inputId="{{ form.vars.id }}" value="{{ form.vars.value }}"/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItemPicker
{
  /**
   * @var string id of the input of the field
   */
  public string $inputId = '';

  /**
   * @var string|null keyname of the picto chosen
   */
  public ?string $value = null;

  /**
   * @var string id of the shared modal
   */
  public string $modalId = GraphicItemPickerAdmin::MODAL_ID;

  /**
   * @var string|null URL of the modal (page module graphic-items-picker), computed
   */
  public ?string $url = null;

  /**
   * GraphicItemPicker constructor
   *
   * @param UrlGeneratorInterface $urlGenerator
   * @param ModuleRegistry        $moduleRegistry
   * @param ModuleAccess          $moduleAccess
   */
  public function __construct(
    private readonly UrlGeneratorInterface $urlGenerator,
    private readonly ModuleRegistry $moduleRegistry,
    private readonly ModuleAccess $moduleAccess,
  ) {
  }

  /**
   * preMount
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setRequired('inputId')
      ->setAllowedTypes('inputId', ['string']);
    $resolver->setDefault('value', null)
      ->setAllowedTypes('value', ['null', 'string']);
    $resolver->setNormalizer('value', static fn (Options $options, ?string $value): ?string => '' === $value ? null : $value);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   * The URL of the modal, null when the module does not exist, when the user does not have its role or when its
   * route does not exist.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    $this->url = null;
    if (!$this->moduleRegistry->has(GraphicItemPickerAdmin::MODULE_PATH) || !$this->moduleAccess->isGranted($this->moduleRegistry->get(GraphicItemPickerAdmin::MODULE_PATH), ModuleAction::LIST))
    {
      return $data;
    }
    try
    {
      $this->url = $this->urlGenerator->generate(AdminUrlGenerator::routeName(GraphicItemPickerAdmin::MODULE_PATH, ModuleAction::LIST));
    }
    catch (RouteNotFoundException)
    {
      $this->url = null;
    }

    return $data;
  }
}
