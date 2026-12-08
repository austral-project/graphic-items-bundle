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

namespace Austral\GraphicItemsBundle\Source;

use Austral\Contracts\Entity\EntityInterface;
use Austral\Contracts\File\FileInterface;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\GraphicItemsBundle\Entity\Interfaces\ItemInterface;
use Austral\GraphicItemsBundle\EntityManager\ItemEntityManager;
use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Model\PictoGroup;
use Austral\ToolsBundle\AustralTools;
use Doctrine\ORM\QueryBuilder;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Austral Custom Picto Source.
 *
 * The custom pictos of the database (entity Item and its file "picto"), named custom/<keyname>, grouped by
 * category. They are read once by request, never cached: a picto saved in the admin is seen at once.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class CustomPictoSource implements PictoSourceInterface, ResetInterface
{
  /**
   * Name of the library.
   */
  public const string NAME = 'custom';

  /**
   * Field of the file of the custom pictos.
   */
  private const string FILE_FIELD = 'picto';

  /**
   * @var array<string, Picto>|null
   */
  private ?array $pictos = null;

  /**
   * @var list<PictoGroup>|null
   */
  private ?array $groups = null;

  /**
   * CustomPictoSource constructor
   *
   * @param ItemEntityManager $items
   * @param Mapping<object>   $mapping
   */
  public function __construct(
    private readonly ItemEntityManager $items,
    private readonly Mapping $mapping,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return self::NAME;
  }

  /**
   * {@inheritDoc}
   */
  public function all(): array
  {
    $this->load();

    return $this->pictos ?? [];
  }

  /**
   * {@inheritDoc}
   */
  public function get(string $keyname): ?Picto
  {
    return $this->all()[$keyname] ?? null;
  }

  /**
   * {@inheritDoc}
   */
  public function groups(): array
  {
    $this->load();

    return $this->groups ?? [];
  }

  /**
   * {@inheritDoc}
   */
  public function reset(): void
  {
    $this->pictos = null;
    $this->groups = null;
  }

  /**
   * load
   * The items with a file, by position of their category, then by name.
   *
   * @return void
   */
  private function load(): void
  {
    if (null !== $this->pictos)
    {
      return;
    }
    $this->pictos = [];
    $groups = [];
    // Not static: entity-bundle binds the closure to the repository (Closure::call())
    $items = $this->items->selectAll('category.position', 'ASC', function (QueryBuilder $queryBuilder): void {
      $queryBuilder->leftJoin('root.category', 'category')->addSelect('category')
        ->addOrderBy('root.name', 'ASC');
    });
    foreach ($items as $item)
    {
      // A keyname that cannot be a segment of the route of the pictos is ignored
      if (!$item instanceof ItemInterface || !$item instanceof FileInterface || !Picto::isValidName((string) $item->getKeyname()))
      {
        continue;
      }
      $path = $this->filePath($item);
      if (null === $path)
      {
        continue;
      }
      $keyname = self::NAME."/{$item->getKeyname()}";
      $picto = Picto::create($keyname)
        ->setCategory(self::NAME)
        ->setKeynameReal($item->getKeyname())
        ->setTitle($item->getName())
        ->setPath($path)
        ->setIsSVG(str_contains((string) AustralTools::mimeType($path), 'svg'));
      $this->pictos[$keyname] = $picto;

      $category = $item->getCategory();
      $groupKey = self::NAME.'-'.($category instanceof EntityInterface ? $category->getId() : 'default');
      $groups[$groupKey] ??= [
        'label' => null !== $category ? (string) $category->getName() : 'graphic-item.type.custom-picto',
        'translate' => null === $category,
        'pictos' => [],
      ];
      $groups[$groupKey]['pictos'][$keyname] = $picto;
    }

    $this->groups = [];
    foreach ($groups as $key => $group)
    {
      $this->groups[] = new PictoGroup($key, $group['label'], $group['translate'], $group['pictos']);
    }
  }

  /**
   * filePath
   *
   * @param FileInterface<object> $item
   *
   * @return string|null The file of the picto, null when the item has none
   */
  private function filePath(FileInterface $item): ?string
  {
    $fieldMapping = $this->mapping->getFieldsMappingByFieldname($item->getClassnameForMapping(), FieldFileMapping::class, self::FILE_FIELD);

    return $fieldMapping instanceof FieldFileMapping ? $fieldMapping->getObjectFilePath($item) : null;
  }
}
