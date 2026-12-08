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

use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\PageAdminEvent;
use Austral\FormBundle\Mapper\FormMapper;
use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPickerAdmin;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemAdmin;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemCategoryAdmin;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * The modules of the admin: the keyname of an item or a category is its name when it is saved without one, and is
 * shown to a root user only, in the fieldset devConfig (as in domain-bundle); the page module of the modal of the
 * selector answers the JSON of the Modal of design-bundle.
 */
final class AdminTest extends TestCase
{
  public function testAnItemWithoutKeynameGetsItsName(): void
  {
    $item = new Item()->setName('My Logo');
    new ItemAdmin($this->checker(false), ItemCategory::class)->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($item));

    self::assertSame('my-logo', $item->getKeyname());
  }

  public function testTheKeynameOfAnItemIsKept(): void
  {
    $item = new Item()->setName('My Logo')->setKeyname('logo');
    new ItemAdmin($this->checker(false), ItemCategory::class)->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($item));

    self::assertSame('logo', $item->getKeyname());
  }

  public function testACategoryWithoutKeynameGetsItsName(): void
  {
    $category = new ItemCategory()->setName('My Brands');
    new ItemCategoryAdmin($this->checker(false))->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($category));
    self::assertSame('my-brands', $category->getKeyname());

    $kept = new ItemCategory()->setName('My Brands')->setKeyname('brands');
    new ItemCategoryAdmin($this->checker(false))->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($kept));
    self::assertSame('brands', $kept->getKeyname());
  }

  public function testTheListenersOfTheModules(): void
  {
    self::assertSame(['formSaveBefore'], new ItemAdmin($this->checker(false), ItemCategory::class)->getListeners(AdminEvents::FORM_SAVE_BEFORE));
    self::assertSame(['formSaveBefore'], new ItemCategoryAdmin($this->checker(false))->getListeners(AdminEvents::FORM_SAVE_BEFORE));
  }

  /**
   * admins
   * The modules of the items and of the categories, by the root role of the user.
   *
   * @return iterable<string, array{string, bool}>
   */
  public static function admins(): iterable
  {
    yield 'item, root' => [ItemAdmin::class, true];
    yield 'item, not root' => [ItemAdmin::class, false];
    yield 'category, root' => [ItemCategoryAdmin::class, true];
    yield 'category, not root' => [ItemCategoryAdmin::class, false];
  }

  /**
   * testTheKeynameIsInTheFieldsetDevConfigForARootUser
   *
   * @param class-string<ItemAdmin|ItemCategoryAdmin> $class
   * @param bool                                      $isRoot
   *
   * @return void
   */
  #[DataProvider('admins')]
  public function testTheKeynameIsInTheFieldsetDevConfigForARootUser(string $class, bool $isRoot): void
  {
    $checker = $this->checker($isRoot);
    $admin = ItemAdmin::class === $class ? new ItemAdmin($checker, ItemCategory::class) : new ItemCategoryAdmin($checker);
    $mapper = new FormMapper();
    $object = ItemAdmin::class === $class ? new Item() : new ItemCategory();

    $admin->configureFormMapper(self::formEvent($object, $mapper));

    $fieldset = $mapper->getFieldset('devConfig');
    self::assertNotNull($fieldset);
    self::assertSame('fieldset.dev.config', $fieldset->getLabel());
    self::assertTrue($fieldset->isCollapse());
    self::assertSame($isRoot, $fieldset->isVisible());
    self::assertSame(['keyname'], $fieldset->getFieldNames());
    self::assertSame($isRoot, $mapper->getFields()['keyname']->isVisible());
    self::assertNotContains('keyname', $mapper->getFieldset('generalInformation')?->getFieldNames() ?? []);
  }

  public function testTheModalOfTheSelectorIsTheJsonOfTheModalOfDesignBundle(): void
  {
    $twig = new Environment(new ArrayLoader([
      GraphicItemPickerAdmin::TEMPLATE => '{{ modalId }}:{% for group in groups %}{{ group.key }}={{ group.pictos|length }};{% endfor %}',
    ]), ['strict_variables' => true]);
    $admin = new GraphicItemPickerAdmin(new GraphicItemsKit()->management(), $twig);
    $event = new \ReflectionClass(PageAdminEvent::class)->newInstanceWithoutConstructor();

    $admin->callAction('pictos', $event);

    $response = $event->getResponse();
    self::assertInstanceOf(JsonResponse::class, $response);
    $data = json_decode((string) $response->getContent(), true);
    self::assertIsArray($data);
    self::assertSame('success', $data['status']);
    self::assertSame('graphic-item-picker:austral-picto=2;simple-icons=3;my-icons=3;', $data['templateHtml']);
  }

  public function testTheTemplateOfTheModalExists(): void
  {
    self::assertSame('graphic-items-picker', GraphicItemPickerAdmin::MODULE_PATH);
    self::assertFileExists(__DIR__.'/../../../templates/admin/graphic-item-picker-modal/graphic-item-picker-modal.html.twig');
    self::assertStringStartsWith('@AustralGraphicItems/admin/graphic-item-picker-modal/', GraphicItemPickerAdmin::TEMPLATE);
  }

  /**
   * formEvent
   * An event of the form of a module, only its object and its mapper are read by the modules of the bundle.
   *
   * @param object          $object
   * @param FormMapper|null $mapper
   *
   * @return FormAdminEvent
   */
  private static function formEvent(object $object, ?FormMapper $mapper = null): FormAdminEvent
  {
    $event = new \ReflectionClass(FormAdminEvent::class)->newInstanceWithoutConstructor();
    new \ReflectionProperty(FormAdminEvent::class, 'object')->setValue($event, $object);
    new \ReflectionProperty(FormAdminEvent::class, 'mapper')->setValue($event, $mapper ?? new FormMapper());

    return $event;
  }

  /**
   * checker
   * The authorization checker of the admin: ROLE_ROOT granted or not.
   *
   * @param bool $isRoot
   *
   * @return AuthorizationCheckerInterface
   */
  private function checker(bool $isRoot): AuthorizationCheckerInterface
  {
    $checker = $this->createStub(AuthorizationCheckerInterface::class);
    $checker->method('isGranted')->willReturnCallback(static fn (mixed $attribute): bool => $isRoot && 'ROLE_ROOT' === $attribute);

    return $checker;
  }
}
