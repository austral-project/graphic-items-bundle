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

use Austral\GraphicItemsBundle\Model\Picto;
use Symfony\Component\String\UnicodeString;
use Symfony\Contracts\Cache\CacheInterface;

use function Symfony\Component\String\u;

/**
 * Austral Simple Icons Source.
 *
 * The icons of the package simple-icons/simple-icons (15): the data of data/simple-icons.json (a list of icons:
 * title, hex, optional slug) and the files icons/<slug>.svg. Named simple-icons/<slug>, with the color of the brand.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class SimpleIconsSource extends AbstractFilePictoSource
{
  /**
   * Name of the library.
   */
  public const string NAME = 'simple-icons';

  /**
   * Characters replaced in a title to get the slug of an icon, as titleToSlug() of the SDK of Simple Icons.
   */
  private const array SLUG_REPLACEMENTS = [
    '+' => 'plus',
    '.' => 'dot',
    '&' => 'and',
    'đ' => 'd',
    'ħ' => 'h',
    'ı' => 'i',
    'ĸ' => 'k',
    'ŀ' => 'l',
    'ł' => 'l',
    'ß' => 'ss',
    'ŧ' => 't',
    'ø' => 'o',
  ];

  /**
   * SimpleIconsSource constructor
   *
   * @param string         $path  folder of the package simple-icons/simple-icons
   * @param CacheInterface $cache cache.system
   */
  public function __construct(private readonly string $path, CacheInterface $cache)
  {
    parent::__construct($cache);
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return self::NAME;
  }

  /**
   * titleToSlug
   * The slug of an icon without "slug" in the data: titleToSlug() of the SDK of Simple Icons (sdk.mjs).
   *
   * @param string $title
   *
   * @return string
   */
  public static function titleToSlug(string $title): string
  {
    $slug = strtr(u($title)->lower()->toString(), self::SLUG_REPLACEMENTS);
    $slug = u($slug)->normalize(UnicodeString::NFD)->toString();

    return (string) preg_replace('/[^a-z\d]/', '', $slug);
  }

  /**
   * {@inheritDoc}
   */
  protected function getGroupLabel(): string
  {
    return 'graphic-item.type.simple-icon';
  }

  /**
   * {@inheritDoc}
   */
  protected function isGroupLabelTranslated(): bool
  {
    return true;
  }

  /**
   * {@inheritDoc}
   */
  public function getCacheKey(): string
  {
    return 'austral_graphic_items.simple_icons.'.md5($this->path);
  }

  /**
   * {@inheritDoc}
   */
  protected function scan(): array
  {
    $dataPath = $this->path.'/data/simple-icons.json';
    $content = is_file($dataPath) ? file_get_contents($dataPath) : false;
    $icons = false !== $content ? json_decode($content, true) : null;
    if (!\is_array($icons))
    {
      return [];
    }

    $pictos = [];
    foreach ($icons as $icon)
    {
      if (!\is_array($icon) || !\is_string($icon['title'] ?? null))
      {
        continue;
      }
      $slug = \is_string($icon['slug'] ?? null) ? $icon['slug'] : self::titleToSlug($icon['title']);
      $path = $this->path."/icons/{$slug}.svg";
      if (!Picto::isValidName($slug) || !is_file($path))
      {
        continue;
      }
      $keyname = self::NAME."/{$slug}";
      $pictos[$keyname] = $this->svgPicto($keyname, self::NAME, $slug, $path, $icon['title'], \is_string($icon['hex'] ?? null) ? $icon['hex'] : null);
    }

    return $pictos;
  }
}
