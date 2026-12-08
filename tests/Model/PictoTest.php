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

namespace Austral\GraphicItemsBundle\Tests\Model;

use Austral\GraphicItemsBundle\Model\Picto;
use PHPUnit\Framework\TestCase;

/**
 * The pictos are kept in cache.system as arrays: toArray() and fromArray() give the same picto.
 */
final class PictoTest extends TestCase
{
  public function testTheArrayOfThePictoGivesTheSamePicto(): void
  {
    $picto = Picto::create('simple-icons/facebook')
      ->setCategory('simple-icons')
      ->setKeynameReal('facebook')
      ->setTitle('Facebook')
      ->setHexa('0866FF')
      ->setPath('/srv/facebook.svg')
      ->setIsSVG(true)
      ->setViewBox('0 0 24 24');

    $values = $picto->toArray();

    self::assertSame([
      'keyname' => 'simple-icons/facebook',
      'category' => 'simple-icons',
      'keynameReal' => 'facebook',
      'title' => 'Facebook',
      'hexa' => '0866FF',
      'path' => '/srv/facebook.svg',
      'isSVG' => true,
      'viewBox' => '0 0 24 24',
    ], $values);
    self::assertEquals($picto, Picto::fromArray($values));
    self::assertSame($values, Picto::fromArray(unserialize(serialize($values)))->toArray());
  }

  public function testThePictoHasNoContentNorSvgPath(): void
  {
    self::assertFalse(property_exists(Picto::class, 'svgPath'), 'svgPath is removed in 4.0.');
    self::assertFalse(property_exists(Picto::class, 'content'), 'The content is read when the picto is rendered.');
  }

  public function testTheDefaults(): void
  {
    $picto = new Picto();

    self::assertNull($picto->getKeyname());
    self::assertFalse($picto->getIsSVG());
    self::assertSame('', $picto->getViewBox());
    self::assertSame('', $picto->searchValue());
  }

  public function testTheSearchValueIsTheNameAndTheTitle(): void
  {
    self::assertSame('dotnet .NET', Picto::create('simple-icons/dotnet')->setKeynameReal('dotnet')->setTitle('.NET')->searchValue());
    self::assertSame('cog', Picto::create('austral-picto/cog')->setKeynameReal('cog')->setTitle('')->searchValue());
  }
}
