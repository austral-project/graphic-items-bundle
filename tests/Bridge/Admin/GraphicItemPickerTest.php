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

namespace Austral\GraphicItemsBundle\Tests\Bridge\Admin;

use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\AdminBundle\Security\ModuleAccess;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPicker;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPickerAdmin;
use Austral\GraphicItemsBundle\Tests\Fixtures\RoleChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Austral:GraphicItemPicker (bridge of admin-bundle): the picto chosen of a field and the URL of the shared modal
 * (page module graphic-items-picker of the admin), null without the module, its role or its route: the button
 * "choose" is then disabled.
 */
final class GraphicItemPickerTest extends TestCase
{
  /**
   * Role of the page module graphic-items-picker.
   */
  private const string ROLE = 'ROLE_GRAPHIC_ITEMS_PICKER';

  /**
   * testTheUrlOfTheModalIsTheRouteOfThePageModule
   *
   * @return void
   */
  public function testTheUrlOfTheModalIsTheRouteOfThePageModule(): void
  {
    $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
    $urlGenerator->expects(self::once())
      ->method('generate')
      ->with('austral_admin.module.graphic-items-picker.list')
      ->willReturn('/admin/graphic-items-picker');
    $roles = new RoleChecker([self::ROLE]);
    $component = self::picker($urlGenerator, roles: $roles);

    $data = $component->preMount(['inputId' => 'item_picto', 'value' => 'austral-picto/cog']);
    $component->postMount([]);

    self::assertSame('item_picto', $data['inputId']);
    self::assertSame('austral-picto/cog', $data['value']);
    self::assertSame('/admin/graphic-items-picker', $component->url);
    self::assertSame(GraphicItemPickerAdmin::MODAL_ID, $component->modalId);
    self::assertSame([self::ROLE], $roles->asked, 'The role of the module, as admin-bundle names it.');
  }

  /**
   * testWithoutTheRoleTheModalHasNoUrl
   * The button "choose" is disabled: the user could not load the modal.
   *
   * @return void
   */
  public function testWithoutTheRoleTheModalHasNoUrl(): void
  {
    $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
    $urlGenerator->expects(self::never())->method('generate');
    $component = self::picker($urlGenerator, roles: new RoleChecker(['ROLE_ADMIN_ACCESS', 'ROLE_CONFIG_GRAPHIC_ITEM']));

    $component->postMount([]);

    self::assertNull($component->url);
  }

  /**
   * testWithoutTheModuleTheModalHasNoUrl
   *
   * @return void
   */
  public function testWithoutTheModuleTheModalHasNoUrl(): void
  {
    $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
    $urlGenerator->expects(self::never())->method('generate');
    $component = self::picker($urlGenerator, new ModuleRegistry(), new RoleChecker([self::ROLE]));

    $component->postMount([]);

    self::assertNull($component->url);
  }

  /**
   * testWithoutTheRouteTheModalHasNoUrl
   *
   * @return void
   */
  public function testWithoutTheRouteTheModalHasNoUrl(): void
  {
    $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
    $urlGenerator->method('generate')->willThrowException(new RouteNotFoundException());
    $component = self::picker($urlGenerator, roles: new RoleChecker([self::ROLE]));

    $component->postMount([]);

    self::assertNull($component->url);
  }

  /**
   * testAnEmptyValueIsNoPicto
   *
   * @return void
   */
  public function testAnEmptyValueIsNoPicto(): void
  {
    $component = self::picker($this->createStub(UrlGeneratorInterface::class));

    self::assertNull($component->preMount(['inputId' => 'item_picto', 'value' => ''])['value']);
    self::assertNull($component->preMount(['inputId' => 'item_picto'])['value']);
  }

  /**
   * testTheInputIsRequired
   *
   * @return void
   */
  public function testTheInputIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);

    self::picker($this->createStub(UrlGeneratorInterface::class))->preMount([]);
  }

  /**
   * registry
   * The modules of the admin with the page module of the modal, as in the austral_admin.yaml of the bridge.
   *
   * @return ModuleRegistry
   */
  public static function registry(): ModuleRegistry
  {
    return new ModuleRegistry([
      GraphicItemPickerAdmin::MODULE_PATH => [
        'key' => GraphicItemPickerAdmin::MODULE_PATH,
        'path' => GraphicItemPickerAdmin::MODULE_PATH,
        'route' => GraphicItemPickerAdmin::MODULE_PATH,
        'admin' => GraphicItemPickerAdmin::class,
        'navigation' => ['enabled' => false],
        'actions' => ['index' => 'pictos'],
      ],
    ]);
  }

  /**
   * picker
   *
   * @param UrlGeneratorInterface $urlGenerator
   * @param ModuleRegistry|null   $registry     the modules with graphic-items-picker by default
   * @param RoleChecker|null      $roles        no role by default
   *
   * @return GraphicItemPicker
   */
  private static function picker(UrlGeneratorInterface $urlGenerator, ?ModuleRegistry $registry = null, ?RoleChecker $roles = null): GraphicItemPicker
  {
    $registry ??= self::registry();

    return new GraphicItemPicker($urlGenerator, $registry, new ModuleAccess($roles ?? new RoleChecker(), $registry));
  }
}
