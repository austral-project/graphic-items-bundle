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

namespace Austral\GraphicItemsBundle\Services;

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Source\AbstractFilePictoSource;
use Austral\GraphicItemsBundle\Source\AustralPictoSource;
use Austral\GraphicItemsBundle\Source\PictoSourceInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Austral Picto Libraries.
 *
 * The libraries of the bundle for the selector of the field Austral:Form:Fields:Picto of design-bundle, in the format
 * of assets/svg/svg.json of design-bundle: the pictos by keyname, {keyname, category, categoryEntitled, entitled,
 * source | url}. A library is a source of the bundle other than austral-picto (design-bundle has it): simple-icons,
 * the libraries of extend_libraries_picto, custom. The category of a picto is its group (the library, or a category
 * of the custom pictos), categoryEntitled its label (translated, domain austral); source is the SVG of the picto
 * (GraphicItemSvg: a custom picto cleaned), url the route austral_graphic_items_icon for a custom picto that is not an
 * SVG. A library of files is kept in cache.system by locale (cleared by cache:clear), with its version: a hash of its
 * content.
 *
 * @phpstan-type LibraryPicto array{keyname: string, category: string, categoryEntitled: string, entitled: string, source?: string, url?: string}
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class PictoLibraries
{
  /**
   * PictoLibraries constructor
   *
   * @param GraphicItemManagement $graphicItemManagement
   * @param GraphicItemSvg        $graphicItemSvg
   * @param UrlGeneratorInterface $urlGenerator
   * @param TranslatorInterface   $translator
   * @param CacheInterface        $cache                 cache.system
   */
  public function __construct(
    private GraphicItemManagement $graphicItemManagement,
    private GraphicItemSvg $graphicItemSvg,
    private UrlGeneratorInterface $urlGenerator,
    private TranslatorInterface $translator,
    private CacheInterface $cache,
  ) {
  }

  /**
   * getNames
   *
   * @return list<string> the names of the libraries
   */
  public function getNames(): array
  {
    return array_values(array_filter(array_keys($this->graphicItemManagement->getSources()), static fn (string $name): bool => AustralPictoSource::NAME !== $name));
  }

  /**
   * getVersion
   * The version of a library of files: a hash of its content (the pictos, their SVG, their labels in the locale),
   * computed once then read from cache.system. Null for the custom pictos (read from the database) or an unknown
   * library.
   *
   * @param string $name
   * @param string $locale
   *
   * @return string|null
   */
  public function getVersion(string $name, string $locale): ?string
  {
    $source = $this->getSource($name);

    if (!$source instanceof AbstractFilePictoSource)
    {
      return null;
    }
    /** @var string $version */
    $version = $this->cache->get($this->cacheKey($source, $locale).'.version', fn (): string => md5(serialize($this->pictos($source, $locale))));

    return $version;
  }

  /**
   * export
   *
   * @param string $name
   * @param string $locale
   *
   * @return array<string, LibraryPicto>|null the pictos of the library by keyname, null for an unknown library
   */
  public function export(string $name, string $locale): ?array
  {
    $source = $this->getSource($name);
    if (null === $source)
    {
      return null;
    }

    return $source instanceof AbstractFilePictoSource ? $this->pictos($source, $locale) : $this->build($source, $locale);
  }

  /**
   * pictos
   * The pictos of a library of files, built once then read from cache.system.
   *
   * @param AbstractFilePictoSource $source
   * @param string                  $locale
   *
   * @return array<string, LibraryPicto>
   */
  private function pictos(AbstractFilePictoSource $source, string $locale): array
  {
    /** @var array<string, LibraryPicto> $pictos */
    $pictos = $this->cache->get($this->cacheKey($source, $locale), fn (): array => $this->build($source, $locale));

    return $pictos;
  }

  /**
   * cacheKey
   * Key of a library of files in cache.system.
   *
   * @param AbstractFilePictoSource $source
   * @param string                  $locale
   *
   * @return string
   */
  private function cacheKey(AbstractFilePictoSource $source, string $locale): string
  {
    return 'austral_graphic_items.library_json.'.md5($source->getCacheKey().'|'.$locale);
  }

  /**
   * getSource
   *
   * @param string $name
   *
   * @return PictoSourceInterface|null
   */
  private function getSource(string $name): ?PictoSourceInterface
  {
    return AustralPictoSource::NAME !== $name ? $this->graphicItemManagement->getSources()[$name] ?? null : null;
  }

  /**
   * build
   *
   * @param PictoSourceInterface $source
   * @param string               $locale
   *
   * @return array<string, LibraryPicto>
   */
  private function build(PictoSourceInterface $source, string $locale): array
  {
    $pictos = [];
    foreach ($source->groups() as $group)
    {
      $label = $group->translateLabel ? $this->translator->trans($group->label, [], 'austral', $locale) : $group->label;
      foreach ($group->pictos as $keyname => $picto)
      {
        $values = $this->values($picto, $group->key, $label);
        if (null !== $values)
        {
          $pictos[$keyname] = $values;
        }
      }
    }

    return $pictos;
  }

  /**
   * values
   *
   * @param Picto  $picto
   * @param string $category
   * @param string $categoryEntitled
   *
   * @return LibraryPicto|null null for a picto without name or whose SVG can not be read
   */
  private function values(Picto $picto, string $category, string $categoryEntitled): ?array
  {
    $keyname = $picto->getKeyname();
    if (null === $keyname)
    {
      return null;
    }
    $values = [
      'keyname' => $keyname,
      'category' => $category,
      'categoryEntitled' => $categoryEntitled,
      'entitled' => $picto->getTitle() ?? $picto->getKeynameReal() ?? $keyname,
    ];
    if (!$picto->getIsSVG())
    {
      return $values + ['url' => $this->urlGenerator->generate('austral_graphic_items_icon', ['keyname' => $keyname])];
    }
    // The same markup at every request (no random suffix of the ids): the ETag of the custom pictos is their content
    $source = $this->graphicItemSvg->render($picto, idReplace: false);

    return null !== $source ? $values + ['source' => $source] : null;
  }
}
