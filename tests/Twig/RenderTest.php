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

namespace Austral\GraphicItemsBundle\Tests\Twig;

use Austral\GraphicItemsBundle\Controller\PictoLibraryController;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\RenderKernel;
use Austral\GraphicItemsBundle\Tests\Fixtures\RoleChecker;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

/**
 * The pictos rendered by Twig in a kernel: Austral:GraphicItem in Austral:Picto of design-bundle, the service of
 * rendering from PHP, the cell of the lists and the routes of the pictos; the pictos of the bundle in Austral:Picto
 * (provider) and in the selector of the field Austral:Form:Fields:Picto (JSON of the libraries).
 */
final class RenderTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return RenderKernel::class;
  }

  protected function tearDown(): void
  {
    parent::tearDown();
    restore_exception_handler();
  }

  public function testAPictoInTheComponentPictoOfDesignBundle(): void
  {
    $html = $this->render('<twig:Austral:GraphicItem keyname="austral-picto/cog" size="sm" class="my-class"/>');

    self::assertMatchesRegularExpression('/^<span\s+class="picto fill size-sm graphic-item my-class"[^>]*>\s*<svg aria-hidden="true" class="picto-item-svg category-austral-picto"/', $html);
    self::assertStringContainsString('viewBox="0 0 32 32"', $html, 'The picto of the project replaces the one of design-bundle.');
    self::assertStringNotContainsString('<title>', $html);
    self::assertStringNotContainsString('&lt;svg', $html, 'The SVG is not escaped.');
  }

  public function testTheOptionsOfThe31(): void
  {
    $html = $this->render('<twig:Austral:GraphicItem keyname="austral-picto/cog" titleRemove="{{ false }}"/>');

    self::assertStringContainsString('<title>Project cog</title>', $html);
  }

  public function testTheColorOfSimpleIcons(): void
  {
    $html = $this->render('<twig:Austral:GraphicItem keyname="simple-icons/github"/>');

    self::assertMatchesRegularExpression('/<svg aria-hidden="true" class="picto-item-svg category-simple-icons" style="--color-default-picto:#[0-9A-F]{6};--picto-svg-color:var\(--color-default-picto\)"/', $html);
  }

  public function testThePictosOfDesignBundleAndOfALibrary(): void
  {
    $management = self::getContainer()->get('austral.graphic_items.management');
    self::assertInstanceOf(GraphicItemManagement::class, $management);
    self::assertNotNull($management->getPicto('austral-picto/trash'), 'A picto of assets/svg of design-bundle.');

    self::assertStringContainsString('category-icons', $this->render('<twig:Austral:GraphicItem keyname="icons/star"/>'));
  }

  public function testAnUnknownPictoIsNothing(): void
  {
    self::assertSame('', trim($this->render('<twig:Austral:GraphicItem keyname="unknown/cog"/>')));
    self::assertSame('', trim($this->render('<twig:Austral:GraphicItem keyname="austral-picto-cog"/>')));
  }

  public function testTheRenderingFromPhp(): void
  {
    $renderer = self::getContainer()->get('austral.graphic_items.renderer');
    self::assertInstanceOf(GraphicItemRenderer::class, $renderer);

    $html = $renderer->render('simple-icons/github', ['size' => 'lg']);
    self::assertStringContainsString('size-lg', $html);
    self::assertStringContainsString('category-simple-icons', $html);
    self::assertSame('', $renderer->render(null));
  }

  public function testTheCellOfTheLists(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    self::assertStringContainsString('size-sm', $twig->render('@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig', ['value' => 'austral-picto/cog']));
    self::assertSame('', trim($twig->render('@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig', ['value' => null])));
  }

  public function testTheRouteOfAPicto(): void
  {
    $response = self::bootKernel()->handle(Request::create('/graphic-items/icons/austral-picto/cog.svg'));

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame('image/svg+xml', $response->headers->get('Content-Type'));
    self::assertStringContainsString('Project cog', (string) $response->getContent());
  }

  public function testTheRouteOfAnUnknownPictoIsANotFound(): void
  {
    $kernel = self::bootKernel();

    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/icons/austral-picto/unknown.svg'))->getStatusCode());
    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/icons/austral-picto/../../composer.json'))->getStatusCode());
    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/icons/..%2F..%2Fcomposer.svg'))->getStatusCode());
  }

  public function testTheRouteOfTheSprite(): void
  {
    $response = self::bootKernel()->handle(Request::create('/graphic-items/icons.svg'));

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertStringContainsString('id="austral-picto/cog"', (string) $response->getContent());
    self::assertStringContainsString('id="icons/star"', (string) $response->getContent());
  }

  /**
   * testThePictosOfTheBundleInAustralPicto
   * Austral:Picto of design-bundle (the preview of the field of a picto) asks the provider of the bundle after its
   * files: the SVG of the libraries with their category and the color of the brand, a custom picto cleaned, an image
   * for a custom picto that is not an SVG.
   *
   * @return void
   */
  public function testThePictosOfTheBundleInAustralPicto(): void
  {
    $this->customPictos(['malicious' => 'malicious.svg', 'logo' => 'logo.png']);

    self::assertMatchesRegularExpression('/<span\s+class="picto fill size-md"[^>]*>\s*<svg aria-hidden="true" class="picto-item-svg category-simple-icons" style="--color-default-picto:#[0-9A-F]{6};/', $this->render('<twig:Austral:Picto name="simple-icons/github" theme="fill"/>'));
    self::assertStringContainsString('class="picto-item-svg category-icons"', $this->render('<twig:Austral:Picto name="icons/star"/>'));
    $html = $this->render('<twig:Austral:Picto name="custom/malicious"/>');
    self::assertStringContainsString('<svg aria-hidden="true" class="picto-item-svg category-custom"', $html);
    self::assertStringNotContainsStringIgnoringCase('<script', $html);
    self::assertMatchesRegularExpression('#<img src="/graphic-items/icons/custom/logo\.svg" alt="" class="graphic-item category-custom">#', $this->render('<twig:Austral:Picto name="custom/logo"/>'));
    self::assertStringContainsString('Project cog', $this->render('<twig:Austral:Picto name="austral-picto/cog"/>'), 'austral-picto: the files of design-bundle and of the project.');
  }

  /**
   * testTheFieldOfAPictoShowsTheLibrariesOfTheBundle
   * The selector of the field of design-bundle loads the JSON of the libraries of the bundle (prepend of the
   * extension).
   *
   * @return void
   */
  public function testTheFieldOfAPictoShowsTheLibrariesOfTheBundle(): void
  {
    $html = $this->render('<twig:Austral:Form:Fields:Picto id="item_picto" name="item[picto]" value="simple-icons/github"/>');

    self::assertMatchesRegularExpression('/<div[^>]*class="picker appearance-box picto-field"[^>]*data-picto-field=""/', $html);
    self::assertStringContainsString('category-simple-icons', $html, 'The picto chosen is shown.');
    self::assertStringContainsString('&quot;sources&quot;:[&quot;\/graphic-items\/libraries\/simple-icons.json&quot;,&quot;\/graphic-items\/libraries\/icons.json&quot;,&quot;\/graphic-items\/libraries\/custom.json&quot;]', $html);
  }

  /**
   * testTheJsonOfALibrary
   *
   * @return void
   */
  public function testTheJsonOfALibrary(): void
  {
    $kernel = self::bootKernel();
    $this->roles()->roles = [PictoLibraryController::ROLE];

    $response = $kernel->handle(Request::create('/graphic-items/libraries/simple-icons.json'));

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame('application/json', $response->headers->get('Content-Type'));
    self::assertTrue($response->headers->hasCacheControlDirective('private'));
    self::assertTrue($response->headers->hasCacheControlDirective('no-cache'), 'Revalidated by its ETag.');
    $pictos = json_decode((string) $response->getContent(), true);
    self::assertIsArray($pictos);
    $github = $pictos['simple-icons/github'] ?? null;
    self::assertIsArray($github);
    self::assertSame(['keyname', 'category', 'categoryEntitled', 'entitled', 'source'], array_keys($github), 'The format of svg.json of design-bundle.');
    self::assertSame('simple-icons/github', $github['keyname']);
    self::assertSame('simple-icons', $github['category']);
    self::assertSame('Simple Icon', $github['categoryEntitled'], 'Translated.');
    self::assertSame('GitHub', $github['entitled']);
    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-simple-icons" style="--color-default-picto:#', $github['source']);

    $etag = (string) $response->getEtag();
    self::assertNotSame('', $etag);
    $notModified = $kernel->handle(Request::create('/graphic-items/libraries/simple-icons.json', server: ['HTTP_IF_NONE_MATCH' => $etag]));
    self::assertSame(Response::HTTP_NOT_MODIFIED, $notModified->getStatusCode());

    $library = json_decode((string) $kernel->handle(Request::create('/graphic-items/libraries/icons.json'))->getContent(), true);
    self::assertIsArray($library);
    self::assertSame('icons', $library['icons/star']['category'] ?? null);
    self::assertSame('icons', $library['icons/star']['categoryEntitled'] ?? null, 'The name of a library of the project.');
  }

  /**
   * testTheJsonOfTheCustomPictos
   * The custom pictos by category: an SVG cleaned, the URL of the file of a picto that is not an SVG.
   *
   * @return void
   */
  public function testTheJsonOfTheCustomPictos(): void
  {
    $kernel = self::bootKernel();
    $this->roles()->roles = [PictoLibraryController::ROLE];
    $this->customPictos(['malicious' => 'malicious.svg', 'logo' => 'logo.png']);

    $response = $kernel->handle(Request::create('/graphic-items/libraries/custom.json'));

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    $pictos = json_decode((string) $response->getContent(), true);
    self::assertIsArray($pictos);
    self::assertSame(['custom/logo', 'custom/malicious'], array_keys($pictos));
    self::assertSame('/graphic-items/icons/custom/logo.svg', $pictos['custom/logo']['url'] ?? null);
    self::assertArrayNotHasKey('source', $pictos['custom/logo']);
    self::assertSame('custom-default', $pictos['custom/malicious']['category'] ?? null);
    self::assertSame('Custom', $pictos['custom/malicious']['categoryEntitled'] ?? null);
    $source = $pictos['custom/malicious']['source'] ?? '';
    self::assertIsString($source);
    self::assertStringContainsString('<svg aria-hidden="true" class="picto-item-svg category-custom"', $source);
    foreach (['<script', 'onload', 'foreignobject'] as $removed)
    {
      self::assertStringNotContainsStringIgnoringCase($removed, $source);
    }
    $etag = (string) $response->getEtag();
    self::assertSame(Response::HTTP_NOT_MODIFIED, $kernel->handle(Request::create('/graphic-items/libraries/custom.json', server: ['HTTP_IF_NONE_MATCH' => $etag]))->getStatusCode(), 'ETag of the content.');
  }

  /**
   * testTheJsonOfAnUnknownLibrary
   * austral-picto is in design-bundle, an unknown library is a 404.
   *
   * @return void
   */
  public function testTheJsonOfAnUnknownLibrary(): void
  {
    $kernel = self::bootKernel();
    $this->roles()->roles = [PictoLibraryController::ROLE];

    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/libraries/austral-picto.json'))->getStatusCode());
    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/libraries/unknown.json'))->getStatusCode());
    self::assertSame(Response::HTTP_NOT_FOUND, $kernel->handle(Request::create('/graphic-items/libraries/..%2Fcustom.json'))->getStatusCode());
  }

  /**
   * testTheJsonNeedsTheAccessToTheAdmin
   *
   * @return void
   */
  public function testTheJsonNeedsTheAccessToTheAdmin(): void
  {
    $controller = self::getContainer()->get(PictoLibraryController::class);
    self::assertInstanceOf(PictoLibraryController::class, $controller);
    $this->roles()->roles = ['ROLE_USER'];

    try
    {
      $controller->library(Request::create('/graphic-items/libraries/simple-icons.json'), 'simple-icons');
      self::fail('The access is refused.');
    }
    catch (AccessDeniedException $exception)
    {
      self::assertSame([PictoLibraryController::ROLE], $exception->getAttributes());
    }
  }

  /**
   * testAMaliciousCustomPictoIsCleaned
   * A custom picto uploaded in the admin, rendered by Austral:GraphicItem in a page.
   *
   * @return void
   */
  public function testAMaliciousCustomPictoIsCleaned(): void
  {
    $this->customPictos();

    $html = $this->render('<twig:Austral:GraphicItem keyname="custom/malicious"/><twig:Austral:GraphicItem keyname="custom/javascript-link"/>');

    self::assertSame(2, substr_count($html, '<svg aria-hidden="true" class="picto-item-svg category-custom"'));
    foreach (['<script', 'alert', '<style', 'foreignobject', '<iframe', 'evil.example', 'javascript', 'document.domain', 'data:', 'onload', 'onclick', '<a ', '<a>'] as $removed)
    {
      self::assertStringNotContainsStringIgnoringCase($removed, $html);
    }
    self::assertStringContainsString('<g>'.str_repeat('&#039;', 24).'</g>', $html);
  }

  /**
   * testTheComputedValuesCannotBeGiven
   * svg, src and category are not props: an attribute of that name does not reach the template.
   *
   * @return void
   */
  public function testTheComputedValuesCannotBeGiven(): void
  {
    $html = $this->render('<twig:Austral:GraphicItem keyname="unknown/cog" svg="<svg onload=alert(1)></svg>" src="javascript:alert(1)" category="x"/>');
    self::assertSame('', trim($html));

    $html = $this->render('<twig:Austral:GraphicItem keyname="austral-picto/cog" svg="<svg onload=alert(1)></svg>"/>');
    self::assertStringNotContainsString('alert', $html);
    self::assertStringContainsString('category-austral-picto', $html);
  }

  /**
   * testTheFileOfACustomPictoIsServedInASandbox
   *
   * @return void
   */
  public function testTheFileOfACustomPictoIsServedInASandbox(): void
  {
    $kernel = self::bootKernel();
    $this->customPictos();

    $response = $kernel->handle(Request::create('/graphic-items/icons/custom/malicious.svg'));

    self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    self::assertSame("default-src 'none'; style-src 'unsafe-inline'; sandbox", $response->headers->get('Content-Security-Policy'));
    self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    self::assertSame('image/svg+xml', $response->headers->get('Content-Type'));
  }

  /**
   * testTheSpriteIsNotModifiedWithItsEtag
   *
   * @return void
   */
  public function testTheSpriteIsNotModifiedWithItsEtag(): void
  {
    $kernel = self::bootKernel();
    $etag = (string) $kernel->handle(Request::create('/graphic-items/icons.svg'))->getEtag();
    $management = self::getContainer()->get('austral.graphic_items.management');
    self::assertInstanceOf(GraphicItemManagement::class, $management);
    self::assertSame('"'.md5($management->getSpriteCacheKey()).'"', $etag);

    $response = $kernel->handle(Request::create('/graphic-items/icons.svg', server: ['HTTP_IF_NONE_MATCH' => $etag]));

    self::assertSame(Response::HTTP_NOT_MODIFIED, $response->getStatusCode());
  }

  /**
   * roles
   * The roles of the user of the kernel.
   *
   * @return RoleChecker
   */
  private function roles(): RoleChecker
  {
    $roles = self::getContainer()->get(RoleChecker::class);
    self::assertInstanceOf(RoleChecker::class, $roles);

    return $roles;
  }

  /**
   * customPictos
   * Custom pictos in the database of the kernel (malicious and javascript-link by default).
   *
   * @param array<string, string> $files the files of tests/Fixtures/uploads/picto by keyname
   *
   * @return void
   */
  private function customPictos(array $files = ['malicious' => 'malicious.svg', 'javascript-link' => 'javascript-link.svg']): void
  {
    $doctrine = self::getContainer()->get('doctrine.orm.entity_manager');
    self::assertInstanceOf(EntityManagerInterface::class, $doctrine);
    new SchemaTool($doctrine)->createSchema($doctrine->getMetadataFactory()->getAllMetadata());
    foreach ($files as $keyname => $file)
    {
      $item = new Item();
      $item->setName($keyname)->setKeyname($keyname)->setPicto($file);
      $doctrine->persist($item);
    }
    $doctrine->flush();
  }

  private function render(string $template): string
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig->createTemplate($template)->render();
  }
}
