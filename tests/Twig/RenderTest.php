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

use Austral\GraphicItemsBundle\Bridge\Admin\GraphicItemPickerAdmin;
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;
use Austral\GraphicItemsBundle\Source\CustomPictoSource;
use Austral\GraphicItemsBundle\Tests\Fixtures\Entity\Item;
use Austral\GraphicItemsBundle\Tests\Fixtures\RenderKernel;
use Austral\GraphicItemsBundle\Tests\Fixtures\RoleChecker;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * The pictos rendered by Twig in a kernel: Austral:GraphicItem in Austral:Picto of design-bundle, the service of
 * rendering from PHP, the cell of the lists and the routes of the pictos.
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
   * The modal of the selector with the groups of the sources of files (the custom pictos have their own test).
   */
  public function testTheModalOfTheSelector(): void
  {
    $management = self::getContainer()->get('austral.graphic_items.management');
    self::assertInstanceOf(GraphicItemManagement::class, $management);
    $groups = [];
    foreach ($management->getSources() as $name => $source)
    {
      if (CustomPictoSource::NAME !== $name)
      {
        array_push($groups, ...$source->groups());
      }
    }
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    $html = $twig->render(GraphicItemPickerAdmin::TEMPLATE, ['modalId' => GraphicItemPickerAdmin::MODAL_ID, 'groups' => $groups]);

    self::assertStringContainsString('graphic-item-picker-modal', $html);
    self::assertStringContainsString('<option value="austral-picto">Austral</option>', $html, 'The label of the group is translated.');
    self::assertStringContainsString('<option value="simple-icons">Simple Icon</option>', $html);
    self::assertStringContainsString('<option value="icons">icons</option>', $html, 'The name of a library is not translated.');
    self::assertStringContainsString('data-graphic-item-value="austral-picto/cog"', $html);
    self::assertStringContainsString('src="/graphic-items/icons/austral-picto/cog.svg"', $html);
    self::assertStringContainsString('src="/graphic-items/icons/icons/star.svg"', $html);
    self::assertStringContainsString('data-graphic-item-search-value="dotnet .net"', $html);
  }

  public function testTheSelectorOfAField(): void
  {
    $this->roles()->roles = ['ROLE_GRAPHIC_ITEMS_PICKER'];
    $html = $this->render('<twig:Austral:GraphicItemPicker inputId="item_picto" value="austral-picto/cog"/>');

    self::assertStringContainsString('data-graphic-item-picker="', $html);
    self::assertStringContainsString('&quot;url&quot;:&quot;\\/admin\\/graphic-items-picker&quot;', $html);
    self::assertDoesNotMatchRegularExpression('/<button[^>]*data-graphic-item-open[^>]*disabled|<button[^>]*disabled[^>]*data-graphic-item-open/', $html);
    self::assertStringContainsString('&quot;input&quot;:&quot;#item_picto&quot;', $html);
    self::assertStringContainsString('&quot;modal&quot;:&quot;graphic-item-picker&quot;', $html);
    self::assertStringContainsString('category-austral-picto', $html, 'The picto chosen is shown.');
    self::assertStringContainsString('Select picto', $html);
    self::assertStringContainsString('Delete picto', $html);
  }

  /**
   * testTheButtonChooseIsDisabledWithoutTheRole
   * Without the role of the module graphic-items-picker, the modal cannot be loaded.
   *
   * @return void
   */
  public function testTheButtonChooseIsDisabledWithoutTheRole(): void
  {
    $this->roles()->roles = ['ROLE_ADMIN_ACCESS'];
    $html = $this->render('<twig:Austral:GraphicItemPicker inputId="item_picto"/>');

    self::assertStringContainsString('&quot;url&quot;:null', $html);
    self::assertMatchesRegularExpression('/<button[^>]*data-graphic-item-open[^>]*disabled|<button[^>]*disabled[^>]*data-graphic-item-open/', $html);
    self::assertDoesNotMatchRegularExpression('/<button[^>]*data-graphic-item-clear[^>]*disabled|<button[^>]*disabled[^>]*data-graphic-item-clear/', $html, 'The picto can still be removed.');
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
   * The custom pictos malicious and javascript-link in the database of the kernel.
   *
   * @return void
   */
  private function customPictos(): void
  {
    $doctrine = self::getContainer()->get('doctrine.orm.entity_manager');
    self::assertInstanceOf(EntityManagerInterface::class, $doctrine);
    new SchemaTool($doctrine)->createSchema($doctrine->getMetadataFactory()->getAllMetadata());
    foreach (['malicious', 'javascript-link'] as $keyname)
    {
      $item = new Item();
      $item->setName($keyname)->setKeyname($keyname)->setPicto("{$keyname}.svg");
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
