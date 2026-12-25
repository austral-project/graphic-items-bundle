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

namespace Austral\GraphicItemsBundle\Tests\Controller;

use Austral\GraphicItemsBundle\Controller\GraphicItemsController;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Tests\Fixtures\TemporaryFolder;
use Austral\ToolsBundle\Services\Debug;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Loader\YamlFileLoader;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

/**
 * The routes austral_graphic_items_icon (the file of a picto) and austral_graphic_items_icons (the sprite).
 */
final class GraphicItemsControllerTest extends TestCase
{
  private const string COG = __DIR__.'/../Fixtures/pictos/project/austral-picto/cog.svg';

  /**
   * Headers of the file of a picto.
   */
  private const array FILE_HEADERS = [
    'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
    'X-Content-Type-Options' => 'nosniff',
  ];

  private GraphicItemsKit $kit;

  private GraphicItemsController $controller;

  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $this->kit->item('Logo', 'logo', 'logo.png');
    $this->kit->item('Badge', 'badge', 'badge.svg');
    $this->kit->item('Malicious', 'malicious', 'malicious.svg');
    $this->kit->save();
    $this->controller = new GraphicItemsController($this->kit->management());
  }

  public function testTheFileOfAPicto(): void
  {
    $response = $this->controller->icon(new Request(), 'austral-picto/cog');

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame(file_get_contents(self::COG), $response->getContent());
    self::assertSame('image/svg+xml', $response->headers->get('Content-Type'));
    self::assertSame((string) filesize(self::COG), $response->headers->get('Content-Length'));
    self::assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
    self::assertSame('Generate', $response->headers->get('Austral'));
    self::assertSame('Content-Type, Content-Range, Content-Disposition, Content-Description, Content-Length, Cache-Control', $response->headers->get('Access-Control-Expose-Headers'));
    self::assertTrue($response->headers->hasCacheControlDirective('public'));
    self::assertTrue($response->headers->hasCacheControlDirective('no-cache'), 'Asked again at each use: a file replaced is seen.');
    self::assertFalse($response->headers->hasCacheControlDirective('max-age'));
    self::assertSame(filemtime(self::COG), $response->getLastModified()?->getTimestamp());
    self::assertSame('W/"'.md5('cog.svg|'.filemtime(self::COG).'|'.filesize(self::COG)).'"', $response->getEtag());
  }

  /**
   * fileKeynames
   *
   * @return iterable<string, array{string}>
   */
  public static function fileKeynames(): iterable
  {
    yield 'austral-picto' => ['austral-picto/cog'];
    yield 'simple-icons' => ['simple-icons/facebook'];
    yield 'library' => ['my-icons/star'];
    yield 'custom SVG' => ['custom/malicious'];
    yield 'custom PNG' => ['custom/logo'];
  }

  /**
   * testTheFileOfAPictoIsServedInASandbox
   * A file opened alone runs nothing (Content-Security-Policy) and is never read as another type (nosniff): the
   * file of a custom picto is served as it was uploaded.
   *
   * @param string $keyname
   *
   * @return void
   */
  #[DataProvider('fileKeynames')]
  public function testTheFileOfAPictoIsServedInASandbox(string $keyname): void
  {
    $response = $this->controller->icon(new Request(), $keyname);

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    foreach (self::FILE_HEADERS as $name => $value)
    {
      self::assertSame($value, $response->headers->get($name), $name);
    }

    $request = new Request();
    $request->headers->set('If-None-Match', (string) $response->getEtag());
    $notModified = $this->controller->icon($request, $keyname);
    self::assertSame(Response::HTTP_NOT_MODIFIED, $notModified->getStatusCode());
    self::assertSame('nosniff', $notModified->headers->get('X-Content-Type-Options'));
  }

  /**
   * testTheSpriteHasNoHeaderOfTheFiles
   *
   * @return void
   */
  public function testTheSpriteHasNoHeaderOfTheFiles(): void
  {
    $response = $this->controller->icons(new Request());

    self::assertFalse($response->headers->has('Content-Security-Policy'));
  }

  public function testACustomPictoThatIsNotAnSvg(): void
  {
    $response = $this->controller->icon(new Request(), 'custom/logo');

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame('image/png', $response->headers->get('Content-Type'));
    self::assertSame(file_get_contents(__DIR__.'/../Fixtures/uploads/picto/logo.png'), $response->getContent());
  }

  public function testNotModifiedWithTheEtag(): void
  {
    $etag = (string) $this->controller->icon(new Request(), 'austral-picto/cog')->getEtag();

    $request = new Request();
    $request->headers->set('If-None-Match', $etag);
    $response = $this->controller->icon($request, 'austral-picto/cog');

    self::assertSame(Response::HTTP_NOT_MODIFIED, $response->getStatusCode());
    self::assertSame('', $response->getContent());
  }

  public function testNotModifiedWithTheDateOfTheFile(): void
  {
    $request = new Request();
    $request->headers->set('If-Modified-Since', gmdate('D, d M Y H:i:s', (int) filemtime(self::COG)).' GMT');

    self::assertSame(Response::HTTP_NOT_MODIFIED, $this->controller->icon($request, 'austral-picto/cog')->getStatusCode());

    $old = new Request();
    $old->headers->set('If-Modified-Since', gmdate('D, d M Y H:i:s', (int) filemtime(self::COG) - 3600).' GMT');
    self::assertSame(Response::HTTP_OK, $this->controller->icon($old, 'austral-picto/cog')->getStatusCode());
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function unknownKeynames(): iterable
  {
    yield 'unknown picto' => ['austral-picto/unknown'];
    yield 'unknown library' => ['unknown/cog'];
    yield 'name of the 3.1' => ['austral-picto-cog'];
    yield 'parent folder' => ['austral-picto/../cog'];
    yield 'parent folders' => ['../../../../etc/passwd'];
    yield 'parent folder in the library' => ['my-icons/../library/star'];
    yield 'custom picto without file' => ['custom/unknown'];
  }

  #[DataProvider('unknownKeynames')]
  public function testAnUnknownPictoIsANotFound(string $keyname): void
  {
    $this->expectException(NotFoundHttpException::class);

    $this->controller->icon(new Request(), $keyname);
  }

  public function testTheSprite(): void
  {
    $response = $this->controller->icons(new Request());

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame('image/svg+xml', $response->headers->get('Content-Type'));
    self::assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
    self::assertSame('Generate', $response->headers->get('Austral'));
    self::assertTrue($response->headers->hasCacheControlDirective('public'));
    $content = (string) $response->getContent();
    self::assertSame((string) \strlen($content), $response->headers->get('Content-Length'));
    self::assertStringContainsString('id="austral-picto/cog"', $content);
    self::assertStringNotContainsString('custom/', $content, 'Without the custom pictos.');
    self::assertTrue($response->headers->hasCacheControlDirective('no-cache'));
    self::assertSame('"'.md5($content).'"', $response->getEtag(), 'The ETag is a hash of the content.');

    $request = new Request();
    $request->headers->set('If-None-Match', (string) $response->getEtag());
    $notModified = $this->controller->icons($request);
    self::assertSame(Response::HTTP_NOT_MODIFIED, $notModified->getStatusCode());
    self::assertSame('', $notModified->getContent());
  }

  /**
   * testAFileReplacedIsSentAgain
   * A file replaced at the same URL, by another one of the same time of modification (a deployment, a copy).
   *
   * @return void
   */
  public function testAFileReplacedIsSentAgain(): void
  {
    $folder = new TemporaryFolder();
    try
    {
      $path = $folder->file('photo.svg');
      touch($path, 1700000000);
      $controller = $this->libraryController($folder);
      $request = new Request();
      $request->headers->set('If-None-Match', (string) $controller->icon(new Request(), 'my-icons/photo')->getEtag());
      self::assertSame(Response::HTTP_NOT_MODIFIED, $controller->icon($request, 'my-icons/photo')->getStatusCode());

      $folder->file('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><path d="M0 0"/></svg>');
      touch($path, 1700000000);
      clearstatcache();

      $response = $controller->icon($request, 'my-icons/photo');
      self::assertSame(Response::HTTP_OK, $response->getStatusCode());
      self::assertStringContainsString('0 0 2 2', (string) $response->getContent());
    }
    finally
    {
      $folder->remove();
    }
  }

  /**
   * testTheEtagOfTheSpriteChangesWithTheFiles
   * A picto added then cache:clear: the browser that has the former sprite gets the new one.
   *
   * @return void
   */
  public function testTheEtagOfTheSpriteChangesWithTheFiles(): void
  {
    $folder = new TemporaryFolder();
    try
    {
      $folder->file('first.svg');
      $etag = (string) $this->libraryController($folder)->icons(new Request())->getEtag();
      $request = new Request();
      $request->headers->set('If-None-Match', $etag);

      $this->kit->cache->clear();
      self::assertSame(Response::HTTP_NOT_MODIFIED, $this->libraryController($folder)->icons($request)->getStatusCode(), 'The same files after cache:clear.');

      $folder->file('second.svg');
      $this->kit->cache->clear();
      $response = $this->libraryController($folder)->icons($request);
      self::assertSame(Response::HTTP_OK, $response->getStatusCode());
      self::assertStringContainsString('id="my-icons/second"', (string) $response->getContent());
    }
    finally
    {
      $folder->remove();
    }
  }

  /**
   * testTheSpriteIsNotBuiltWhenTheBrowserHasIt
   * The ETag is checked before the sprite is read: only its version is read from the cache.
   *
   * @return void
   */
  public function testTheSpriteIsNotBuiltWhenTheBrowserHasIt(): void
  {
    $request = new Request();
    $request->headers->set('If-None-Match', (string) $this->controller->icons(new Request())->getEtag());
    $this->kit->cache->keys = [];
    $computed = $this->kit->cache->computed;

    $response = new GraphicItemsController($this->kit->management())->icons($request);

    self::assertSame(Response::HTTP_NOT_MODIFIED, $response->getStatusCode());
    self::assertSame('', $response->getContent());
    self::assertSame([$this->kit->management()->getSpriteCacheKey().'.version'], $this->kit->cache->keys, 'Neither the sprite nor the lists of the sources.');
    self::assertSame($computed, $this->kit->cache->computed, 'Nothing is built.');
  }

  /**
   * testTheSpriteIsBuiltOnce
   *
   * @return void
   */
  public function testTheSpriteIsBuiltOnce(): void
  {
    $content = $this->controller->icons(new Request())->getContent();
    $computed = $this->kit->cache->computed;

    self::assertSame($content, new GraphicItemsController($this->kit->management())->icons(new Request())->getContent());
    self::assertSame($computed, $this->kit->cache->computed, 'The second request reads the sprite from cache.system.');
  }

  /**
   * testAnOldEtagGivesTheSprite
   *
   * @return void
   */
  public function testAnOldEtagGivesTheSprite(): void
  {
    $request = new Request();
    $request->headers->set('If-None-Match', '"'.md5($this->kit->management()->getSpriteCacheKey()).'"');

    self::assertSame(Response::HTTP_OK, $this->controller->icons($request)->getStatusCode());
  }

  public function testTheRoutesOfThe31AreKept(): void
  {
    $routes = self::routes();

    self::assertSame('/graphic-items/icons/{keyname}.svg', $routes->get('austral_graphic_items_icon')?->getPath());
    self::assertSame(GraphicItemsController::class.'::icon', $routes->get('austral_graphic_items_icon')->getDefault('_controller'));
    self::assertSame('/graphic-items/icons.svg', $routes->get('austral_graphic_items_icons')?->getPath());
    self::assertSame(GraphicItemsController::class.'::icons', $routes->get('austral_graphic_items_icons')->getDefault('_controller'));
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function paths(): iterable
  {
    yield 'austral-picto' => ['/graphic-items/icons/austral-picto/cog.svg', 'austral-picto/cog'];
    yield 'simple-icons' => ['/graphic-items/icons/simple-icons/facebook.svg', 'simple-icons/facebook'];
    yield 'custom' => ['/graphic-items/icons/custom/my_logo-2.svg', 'custom/my_logo-2'];
  }

  #[DataProvider('paths')]
  public function testTheKeynameOfTheRouteContainsItsLibrary(string $path, string $keyname): void
  {
    $parameters = new UrlMatcher(self::routes(), new RequestContext())->match($path);

    self::assertSame('austral_graphic_items_icon', $parameters['_route']);
    self::assertSame($keyname, $parameters['keyname']);
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function refusedPaths(): iterable
  {
    yield 'parent folder' => ['/graphic-items/icons/../cog.svg'];
    yield 'parent folder in the name' => ['/graphic-items/icons/austral-picto/../cog.svg'];
    yield 'encoded parent folder' => ['/graphic-items/icons/austral-picto/%2E%2E%2Fcog.svg'];
    yield 'too many folders' => ['/graphic-items/icons/austral-picto/a/cog.svg'];
    yield 'no library' => ['/graphic-items/icons/cog.svg'];
    yield 'library ..' => ['/graphic-items/icons/../cog.svg'];
    yield 'library .' => ['/graphic-items/icons/./cog.svg'];
    yield 'encoded library ..' => ['/graphic-items/icons/%2E%2E/cog.svg'];
    yield 'empty library' => ['/graphic-items/icons//cog.svg'];
    yield 'empty name' => ['/graphic-items/icons/austral-picto/.svg'];
  }

  #[DataProvider('refusedPaths')]
  public function testTheRouteRefusesTheOtherPaths(string $path): void
  {
    $this->expectException(ResourceNotFoundException::class);

    new UrlMatcher(self::routes(), new RequestContext())->match(rawurldecode($path));
  }

  /**
   * testTheRequirementOfTheKeyname
   * Two segments, the first never "." nor "..": a library cannot be a parent folder.
   *
   * @return void
   */
  public function testTheRequirementOfTheKeyname(): void
  {
    self::assertSame('(?!\\.\\.?/)[^/]+/[^/]+', self::routes()->get('austral_graphic_items_icon')?->getRequirement('keyname'));
  }

  /**
   * testANameDotIsMatchedButUnknown
   * The route accepts "." or ".." as the name of a picto (a segment), the sources never give it.
   *
   * @return void
   */
  public function testANameDotIsMatchedButUnknown(): void
  {
    foreach (['austral-picto/.', 'austral-picto/..', '.hidden/cog'] as $keyname)
    {
      $parameters = new UrlMatcher(self::routes(), new RequestContext())->match("/graphic-items/icons/{$keyname}.svg");
      self::assertSame($keyname, $parameters['keyname']);

      try
      {
        $this->controller->icon(new Request(), $keyname);
        self::fail("\"{$keyname}\" is not a picto.");
      }
      catch (NotFoundHttpException)
      {
        self::addToAssertionCount(1);
      }
    }
  }

  /**
   * libraryController
   * The controller on a library "my-icons" of a temporary folder, as in a new request.
   *
   * @param TemporaryFolder $folder
   *
   * @return GraphicItemsController
   */
  private function libraryController(TemporaryFolder $folder): GraphicItemsController
  {
    return new GraphicItemsController(new GraphicItemManagement([$this->kit->librarySource('my-icons', $folder->path)], $this->kit->customSource(), new Debug(), $this->kit->cache));
  }

  private static function routes(): RouteCollection
  {
    return new YamlFileLoader(new FileLocator(__DIR__.'/../../config'))->load('routes.yaml');
  }
}
