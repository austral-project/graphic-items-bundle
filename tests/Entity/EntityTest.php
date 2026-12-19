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

namespace Austral\GraphicItemsBundle\Tests\Entity;

use Austral\Contracts\File\FileInterface;
use Austral\EntityFileBundle\Attribute\UploadParameters;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemCategoryInterface;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\Entity\Item as BaseItem;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\ItemCategory;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use PHPUnit\Framework\TestCase;

/**
 * The entities Item and ItemCategory.
 */
final class EntityTest extends TestCase
{
  public function testTheEntitiesHaveAnUuid(): void
  {
    $item = new Item();
    $category = new ItemCategory();

    self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', (string) $item->getId());
    self::assertMatchesRegularExpression('/^[0-9a-f]{8}-/', (string) $category->getId());
    self::assertNotSame($item->getId(), new Item()->getId());
    self::assertInstanceOf(ItemInterface::class, $item);
    self::assertInstanceOf(FileInterface::class, $item);
    self::assertInstanceOf(ItemCategoryInterface::class, $category);
  }

  public function testTheKeynameIsAKey(): void
  {
    $item = new Item()->setKeyname('My Logo');
    $category = new ItemCategory()->setKeyname('My Brands');

    self::assertSame('my-logo', $item->getKeyname());
    self::assertSame('my-brands', $category->getKeyname());
    self::assertNull($item->setKeyname(null)->getKeyname());
    self::assertNull($category->setKeyname(null)->getKeyname());
  }

  public function testTheSetterOfTheKeynameIsRenamed(): void
  {
    // PHP methods are case-insensitive: the name is checked in the declaration
    self::assertSame('setKeyname', new \ReflectionMethod(ItemInterface::class, 'setKeyname')->getName());
    self::assertSame('setKeyname', new \ReflectionMethod(ItemCategoryInterface::class, 'setKeyname')->getName());
  }

  public function testTheValuesOfAnItem(): void
  {
    $item = new Item();
    $item->setName('Logo')
      ->setPicto('logo.png')
      ->setPictoReelname('my-logo.png')
      ->setPictoAlt('The logo');

    self::assertSame('Logo', $item->getName());
    self::assertSame('Logo', (string) $item);
    self::assertSame('logo.png', $item->getPicto());
    self::assertSame('my-logo.png', $item->getPictoReelname());
    self::assertSame('The logo', $item->getPictoAlt());
    self::assertSame('', (string) new Item());
  }

  public function testTheItemsOfACategory(): void
  {
    $category = new ItemCategory();
    $category->setName('Brands');
    $item = new Item();

    $category->addItem($item)->addItem($item);
    self::assertSame($category, $item->getCategory());
    self::assertCount(1, $category->getItems());

    $category->removeItem($item);
    self::assertNull($item->getCategory());
    self::assertCount(0, $category->getItems());
    self::assertSame('Brands', (string) $category);

    $category->setPosition(3);
    self::assertSame(3, $category->getPosition());
  }

  public function testAnItemIsSavedAndReadAgain(): void
  {
    $kit = new GraphicItemsKit();
    $category = $kit->category('Brands', 1);
    $item = $kit->item('Logo', 'Logo', 'logo.png', $category);
    $item->setPictoReelname('my-logo.png')->setPictoAlt('The logo');
    $kit->save();

    $saved = $kit->doctrine->find(Item::class, $item->getId());
    self::assertInstanceOf(Item::class, $saved);
    self::assertSame('logo', $saved->getKeyname());
    self::assertSame('my-logo.png', $saved->getPictoReelname());
    self::assertSame('The logo', $saved->getPictoAlt());
    self::assertSame($category->getId(), $saved->getCategory() instanceof ItemCategory ? $saved->getCategory()->getId() : null);
  }

  public function testTheNameAndTheAlternativeTextOfThePictoAreInTheEditor(): void
  {
    // entity-file-bundle adds them to the modal of the editor of the picto (form of ItemAdmin)
    $attributes = new \ReflectionProperty(BaseItem::class, 'picto')->getAttributes(UploadParameters::class);
    self::assertCount(1, $attributes);
    $uploadParameters = $attributes[0]->newInstance();

    self::assertSame('pictoReelname', $uploadParameters->virtualNameField);
    self::assertSame('pictoAlt', $uploadParameters->altField);
  }
}
