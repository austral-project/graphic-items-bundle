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

use Austral\GraphicItemsBundle\Services\PictoLibraries;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Austral Picto Library Controller.
 *
 * Route austral_graphic_items_library (/graphic-items/libraries/{library}.json): a library of the bundle in the format
 * of svg.json of design-bundle (PictoLibraries), loaded by the selector of the field Austral:Form:Fields:Picto (the
 * URLs are added to austral_design.picto.sources by the extension). The selector is a field of the admin: the route
 * needs the role of the access to the admin (ROLE_ADMIN_ACCESS), so it must be covered by a firewall that shares the
 * security context of the admin (as the routes of entity-file-bundle). The answer is private, revalidated by its ETag
 * (304 when the browser has it): the key of the list of the files for a library of files, the content for the custom
 * pictos.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class PictoLibraryController
{
  /**
   * Role needed to read a library: the access to the admin.
   */
  public const string ROLE = 'ROLE_ADMIN_ACCESS';

  /**
   * PictoLibraryController constructor
   *
   * @param PictoLibraries                     $pictoLibraries
   * @param AuthorizationCheckerInterface|null $authorizationChecker null without SecurityBundle: every access is refused
   */
  public function __construct(
    private readonly PictoLibraries $pictoLibraries,
    private readonly ?AuthorizationCheckerInterface $authorizationChecker = null,
  ) {
  }

  /**
   * library
   *
   * @param Request $request
   * @param string  $library name of the library (simple-icons, custom, a library of extend_libraries_picto)
   *
   * @return Response
   *
   * @throws AccessDeniedException
   * @throws NotFoundHttpException
   */
  public function library(Request $request, string $library): Response
  {
    if (null === $this->authorizationChecker || !$this->authorizationChecker->isGranted(self::ROLE))
    {
      $exception = new AccessDeniedException('The libraries of pictos need the role '.self::ROLE.'.');
      $exception->setAttributes([self::ROLE]);

      throw $exception;
    }
    $locale = $request->getLocale();
    $response = new JsonResponse();
    $response->setPrivate();
    $response->headers->addCacheControlDirective('no-cache');
    $version = $this->pictoLibraries->getVersion($library, $locale);
    if (null !== $version)
    {
      // A library of files: its ETag is checked before it is read or built
      $response->setEtag($version);
      if ($response->isNotModified($request))
      {
        return $response;
      }
    }
    $pictos = $this->pictoLibraries->export($library, $locale);
    if (null === $pictos)
    {
      throw new NotFoundHttpException('Library of pictos not found');
    }
    // An empty library is an object, as the other libraries
    $response->setData((object) $pictos);
    if (null === $version)
    {
      $response->setEtag(md5((string) $response->getContent()));
      $response->isNotModified($request);
    }

    return $response;
  }
}
