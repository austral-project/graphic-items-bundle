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

namespace Austral\GraphicItemsBundle\Controller;

use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\ToolsBundle\AustralTools;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Austral GraphicItems Controller.
 *
 * Routes austral_graphic_items_icon (/graphic-items/icons/{keyname}.svg, the file of a picto, the custom pictos
 * included) and austral_graphic_items_icons (/graphic-items/icons.svg, the sprite of the pictos of files). The
 * responses can be read from any origin and are kept by the browsers, which ask again at each use whether they changed
 * (no-cache, ETag): the URL of a picto stays the same when its file is replaced.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class GraphicItemsController
{
  /**
   * Headers of the responses, as in 3.1.
   */
  private const array HEADERS = [
    'Access-Control-Allow-Origin' => '*',
    'Austral' => 'Generate',
    'Access-Control-Expose-Headers' => 'Content-Type, Content-Range, Content-Disposition, Content-Description, Content-Length, Cache-Control',
  ];

  /**
   * Headers of the file of a picto: a file opened alone runs nothing and is never read as another type.
   */
  private const array FILE_HEADERS = [
    'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
    'X-Content-Type-Options' => 'nosniff',
  ];

  /**
   * GraphicItemsController constructor
   *
   * @param GraphicItemManagement $graphicItemManagement
   */
  public function __construct(private readonly GraphicItemManagement $graphicItemManagement)
  {
  }

  /**
   * icon
   * The file of a picto: 304 when the browser has it, 404 for an unknown picto. The file is served in a sandbox
   * (Content-Security-Policy), its type never guessed by the browser (nosniff).
   *
   * @param Request $request
   * @param string  $keyname library/name
   *
   * @return Response
   *
   * @throws NotFoundHttpException
   */
  public function icon(Request $request, string $keyname): Response
  {
    $picto = $this->graphicItemManagement->getPicto($keyname);
    $path = $picto?->getPath();
    $lastModified = null !== $path && is_file($path) ? filemtime($path) : false;
    if (null === $picto || null === $path || false === $lastModified)
    {
      throw new NotFoundHttpException('Icon not found');
    }

    $response = new Response('', Response::HTTP_OK, self::HEADERS + self::FILE_HEADERS);
    $response->setPublic();
    $response->headers->addCacheControlDirective('no-cache');
    $response->setLastModified(new \DateTimeImmutable('@'.$lastModified));
    $response->setEtag(md5(basename($path).'|'.$lastModified.'|'.filesize($path)), true);
    if ($response->isNotModified($request))
    {
      return $response;
    }

    $content = (string) file_get_contents($path);
    $response->setContent($content);
    $response->headers->set('Content-Type', $picto->getIsSVG() ? 'image/svg+xml' : (AustralTools::mimeType($path) ?? 'application/octet-stream'));
    $response->headers->set('Content-Length', (string) \strlen($content));

    return $response;
  }

  /**
   * icons
   * The sprite of the pictos of files (not the custom pictos): its ETag is a hash of its content, kept in
   * cache.system and checked before the sprite is read (304 when the browser has it).
   *
   * @param Request $request
   *
   * @return Response
   */
  public function icons(Request $request): Response
  {
    $response = new Response('', Response::HTTP_OK, self::HEADERS);
    $response->setPublic();
    $response->headers->addCacheControlDirective('no-cache');
    $response->setEtag($this->graphicItemManagement->getSpriteVersion());
    if ($response->isNotModified($request))
    {
      return $response;
    }
    $content = $this->graphicItemManagement->getSpriteOutput();
    $response->setContent($content);
    $response->headers->set('Content-Type', 'image/svg+xml');
    $response->headers->set('Content-Length', (string) \strlen($content));

    return $response;
  }
}
