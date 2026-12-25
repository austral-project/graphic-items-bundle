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

use Austral\AdminBundle\Event\AdminEvent;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Module\Module;
use Austral\FormBundle\Mapper\FormMapper;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemAdmin;
use Austral\GraphicItemsBundle\Bridge\Admin\ItemCategoryAdmin;
use Austral\GraphicItemsBundle\EntityManager\ItemEntityManager;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validation;

/**
 * The modules of the admin: the keyname of an item or a category is its name when it is saved without one, and is
 * shown to a root user only, in the fieldset devConfig (as in domain-bundle). The keyname of an item is unique.
 */
final class AdminTest extends TestCase
{
  public function testAnItemWithoutKeynameGetsItsName(): void
  {
    $item = new Item()->setName('My Logo');
    new ItemAdmin($this->checker(false), ItemCategory::class)->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($item));

    self::assertSame('my-logo', $item->getKeyname());
  }

  /**
   * testAnItemWithoutKeynameGetsAFreeOne
   *
   * @return void
   */
  public function testAnItemWithoutKeynameGetsAFreeOne(): void
  {
    $kit = new GraphicItemsKit();
    $kit->item('My Logo', 'my-logo', null);
    $kit->save();

    $item = new Item()->setName('My Logo');
    new ItemAdmin($this->checker(false), ItemCategory::class)->handle(AdminEvents::FORM_SAVE_BEFORE, self::formEvent($item, items: $kit->items));

    self::assertSame('my-logo-2', $item->getKeyname());
  }

  /**
   * testAKeynameOfAnotherItemIsRefused
   * An item that already has the key of another one is still saved: its key does not change by itself.
   *
   * @return void
   */
  public function testAKeynameOfAnotherItemIsRefused(): void
  {
    $kit = new GraphicItemsKit();
    $kit->item('Logo', 'logo', null);
    $kit->save();

    $new = new Item();
    $constraints = $this->constraints($new, 'keyname', $kit);
    $new->setKeyname('Logo');
    self::assertSame(['graphic-item.keyname.used'], self::messages('Logo', $constraints));
    $new->setKeyname('other');
    self::assertSame([], self::messages('other', $constraints));
    $new->setKeyname('');
    self::assertSame([], self::messages('', $constraints), 'It gets a free one when it is saved.');

    $former = new Item();
    $former->setKeyname('logo');
    self::assertSame([], self::messages('logo', $this->constraints($former, 'keyname', $kit)), 'Its key before the form.');
  }

  /**
   * testAnSvgLongerThanTheOnesCleanedIsRefused
   *
   * @return void
   */
  public function testAnSvgLongerThanTheOnesCleanedIsRefused(): void
  {
    $folder = new TemporaryFolder();
    try
    {
      $constraints = $this->constraints(new Item(), 'picto', new GraphicItemsKit());
      $svg = new File($folder->file('small.svg'));
      self::assertSame([], self::messages($svg, $constraints));

      $long = new File($folder->file('long.svg', '<svg xmlns="http://www.w3.org/2000/svg">'.str_repeat(' ', SvgSanitizer::MAX_LENGTH).'</svg>'));
      self::assertSame(['graphic-item.picto.svg_size'], self::messages($long, $constraints));

      $image = new File($folder->file('long.gif', 'GIF89a'.str_repeat(' ', SvgSanitizer::MAX_LENGTH)));
      self::assertSame([], self::messages($image, $constraints), 'An image is not cleaned: the size of the project only.');
    }
    finally
    {
      $folder->remove();
    }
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

  /**
   * constraints
   * The constraints of a field of the form of an item, for a root user.
   *
   * @param Item            $item
   * @param string          $field
   * @param GraphicItemsKit $kit
   *
   * @return list<Constraint>
   */
  private function constraints(Item $item, string $field, GraphicItemsKit $kit): array
  {
    $mapper = new FormMapper();
    new ItemAdmin($this->checker(true), ItemCategory::class)->configureFormMapper(self::formEvent($item, $mapper, $kit->items));

    return $mapper->getFields()[$field]->getConstraints();
  }

  /**
   * messages
   *
   * @param mixed            $value
   * @param list<Constraint> $constraints
   *
   * @return list<string> the messages of the value refused by the constraints, before their translation
   */
  private static function messages(mixed $value, array $constraints): array
  {
    $messages = [];
    foreach (Validation::createValidator()->validate($value, $constraints) as $violation)
    {
      $messages[] = $violation->getMessageTemplate();
    }

    return $messages;
  }

  /**
   * formEvent
   * An event of the form of a module, only its object, its mapper and its entity manager are read by the modules of the
   * bundle.
   *
   * @param object                 $object
   * @param FormMapper|null        $mapper
   * @param ItemEntityManager|null $items
   *
   * @return FormAdminEvent
   */
  private static function formEvent(object $object, ?FormMapper $mapper = null, ?ItemEntityManager $items = null): FormAdminEvent
  {
    $module = new \ReflectionClass(Module::class)->newInstanceWithoutConstructor();
    new \ReflectionProperty(Module::class, 'entityManager')->setValue($module, $items ?? new GraphicItemsKit()->items);
    $event = new \ReflectionClass(FormAdminEvent::class)->newInstanceWithoutConstructor();
    new \ReflectionProperty(AdminEvent::class, 'module')->setValue($event, $module);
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
