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

namespace Austral\GraphicItemsBundle\Tests\Fixtures;

use Austral\EntityBundle\Mapping\FieldMappingInterface;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\Attribute\Path;
use Austral\EntityFileBundle\Attribute\UploadParameters;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;

/**
 * The mapping of the entities of entity-bundle reduced to the file "picto" of the items: the uploaded files are in
 * tests/Fixtures/uploads/picto.
 *
 * @extends Mapping<object>
 */
final class PictoFileMapping extends Mapping
{
  /**
   * Folder of the uploads of the tests.
   */
  public const string UPLOAD_DIR = __DIR__.'/uploads';

  /**
   * @var list<array{string, string, string}> The calls of getFieldsMappingByFieldname()
   */
  public array $calls = [];

  /**
   * @var FieldFileMapping<object>
   */
  private FieldFileMapping $fieldFileMapping;

  /**
   * PictoFileMapping constructor
   * Without the services of the real mapping, never initialised here.
   */
  public function __construct()
  {
    $uploadParameters = new UploadParameters('graphic_items_picto', virtualNameField: 'pictoReelname');
    $uploadParameters->setKeyname('picto');
    $this->fieldFileMapping = new FieldFileMapping($uploadParameters, new Path(self::UPLOAD_DIR));
  }

  /**
   * {@inheritDoc}
   */
  public function getFieldsMappingByFieldname(string $entityClass, string $fieldMappingClass, string $fieldname): ?FieldMappingInterface
  {
    $this->calls[] = [$entityClass, $fieldMappingClass, $fieldname];

    return FieldFileMapping::class === $fieldMappingClass && 'picto' === $fieldname ? $this->fieldFileMapping : null;
  }
}
