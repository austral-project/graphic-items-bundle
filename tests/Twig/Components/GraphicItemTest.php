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

namespace Austral\GraphicItemsBundle\Tests\Twig\Components;

use Austral\GraphicItemsBundle\Services\GraphicItemSvg;
use Austral\GraphicItemsBundle\Tests\Fixtures\GraphicItemsKit;
use Austral\GraphicItemsBundle\Twig\Components\GraphicItem\GraphicItem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Austral:GraphicItem: the SVG of a picto with the attributes of the 3.1 (aria-hidden, classes, color of Simple
 * Icons, <title> removed, unique ids), an <img> for a custom picto that is not an SVG, the SVG of a custom picto
 * cleaned (SvgSanitizer). The component is mounted as symfony/ux-twig-component does it: preMount(), the props,
 * postMount().
 */
final class GraphicItemTest extends TestCase
{
  private GraphicItemsKit $kit;

  /**
   * @var list<array{string, array<string, mixed>}> The routes generated
   */
  private array $routes = [];

  protected function setUp(): void
  {
    $this->kit = new GraphicItemsKit();
    $this->kit->item('Logo', 'logo', 'logo.png');
    $this->kit->item('Badge', 'badge', 'badge.svg');
    $this->kit->item('Malicious', 'malicious', 'malicious.svg');
    $this->kit->item('Javascript link', 'javascript-link', 'javascript-link.svg');
    $this->kit->save();
  }

  public function testTheSvgOfAPicto(): void
  {
    $component = $this->mount(['keyname' => 'austral-picto/cog', 'idReplace' => false]);

    self::assertSame('austral-picto', $component->getCategory());
    self::assertNull($component->getSrc());
    self::assertSame(
      '<svg aria-hidden="true" class="picto-item-svg category-austral-picto" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path d="M0 0h32v32H0z"/></svg>',
      $component->getSvg()
    );
  }

  public function testTheTitleIsRemovedByDefault(): void
  {
    self::assertStringNotContainsString('<title>', (string) $this->mount(['keyname' => 'austral-picto/cog'])->getSvg());
    self::assertStringContainsString('<title>Project cog</title>', (string) $this->mount(['keyname' => 'austral-picto/cog', 'titleRemove' => false])->getSvg());
  }

  public function testTheXmlDeclarationAndTheDoctypeAreRemoved(): void
  {
    $svg = (string) $this->mount(['keyname' => 'austral-picto/activity'])->getSvg();

    self::assertStringStartsWith('<svg aria-hidden="true"', $svg);
    self::assertStringNotContainsString('<?xml', $svg);
    self::assertStringNotContainsString('<!DOCTYPE', $svg);
  }

  public function testTheIdsAreUniqueByDefault(): void
  {
    $svg = (string) $this->mount(['keyname' => 'austral-picto/activity'])->getSvg();

    self::assertSame(1, preg_match('/id="clip-([a-z0-9]{4})"/', $svg, $matches));
    $suffix = $matches[1];
    self::assertStringContainsString("clip-path=\"url(#clip-{$suffix})\"", $svg);
    self::assertStringContainsString("id=\"line-{$suffix}\"", $svg);
    self::assertStringContainsString("href=\"#line-{$suffix}\"", $svg);

    $other = (string) $this->mount(['keyname' => 'austral-picto/activity'])->getSvg();
    self::assertNotSame($svg, $other, 'Two pictos of a page have different ids.');

    $kept = (string) $this->mount(['keyname' => 'austral-picto/activity', 'idReplace' => false])->getSvg();
    self::assertStringContainsString('id="clip"', $kept);
    self::assertStringContainsString('url(#clip)', $kept);
  }

  public function testTheColorOfTheBrandOfSimpleIcons(): void
  {
    $svg = (string) $this->mount(['keyname' => 'simple-icons/facebook'])->getSvg();

    self::assertStringStartsWith(
      '<svg aria-hidden="true" class="picto-item-svg category-simple-icons" style="--color-default-picto:#0866FF;--picto-svg-color:var(--color-default-picto)" role="img"',
      $svg
    );
    self::assertStringNotContainsString('style=', (string) $this->mount(['keyname' => 'my-icons/star'])->getSvg(), 'Only the pictos with a color.');
  }

  public function testACustomPicto(): void
  {
    $svg = $this->mount(['keyname' => 'custom/badge']);
    self::assertSame('custom', $svg->getCategory());
    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-custom"', (string) $svg->getSvg());
    self::assertSame([], $this->routes);

    $image = $this->mount(['keyname' => 'custom/logo', 'alt' => 'Logo']);
    self::assertNull($image->getSvg());
    self::assertSame('/graphic-items/icons/custom/logo.svg', $image->getSrc());
    self::assertSame('custom', $image->getCategory());
    self::assertSame([['austral_graphic_items_icon', ['keyname' => 'custom/logo']]], $this->routes);
  }

  /**
   * testTheAlternativeTextOfACustomPicto
   * The one of the call, "" for a decorative picto, else the one written in the admin.
   *
   * @return void
   */
  public function testTheAlternativeTextOfACustomPicto(): void
  {
    $this->kit->item('Photo', 'photo', 'logo.png')->setPictoAlt('A whisk');
    $this->kit->save();

    self::assertSame('A whisk', $this->mount(['keyname' => 'custom/photo'])->alt);
    self::assertSame('Other', $this->mount(['keyname' => 'custom/photo', 'alt' => 'Other'])->alt);
    self::assertSame('', $this->mount(['keyname' => 'custom/photo', 'alt' => ''])->alt, 'Decorative.');
    self::assertSame('', $this->mount(['keyname' => 'custom/logo'])->alt, 'Without text in the admin.');
  }

  /**
   * testTheSvgOfACustomPictoIsCleaned
   * A custom picto is uploaded in the admin: its SVG is never inserted as it is.
   *
   * @return void
   */
  public function testTheSvgOfACustomPictoIsCleaned(): void
  {
    $svg = (string) $this->mount(['keyname' => 'custom/malicious', 'idReplace' => false])->getSvg();

    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-custom" xmlns="http://www.w3.org/2000/svg"', $svg);
    foreach (['<script', 'alert', '<style', 'foreignobject', '<iframe', 'evil.example', 'javascript', 'data:', 'onload', 'onclick', '<title', '<?xml'] as $removed)
    {
      self::assertStringNotContainsStringIgnoringCase($removed, $svg);
    }
    self::assertStringContainsString('xlink:href="#p"', $svg, 'A reference to the SVG itself is kept.');
    self::assertStringContainsString('fill="url(#g)"', $svg);
    self::assertStringContainsString('viewbox="0 0 10 10"', $svg);
  }

  /**
   * testTheIdsOfACustomPictoCleanedAreUnique
   *
   * @return void
   */
  public function testTheIdsOfACustomPictoCleanedAreUnique(): void
  {
    $svg = (string) $this->mount(['keyname' => 'custom/malicious'])->getSvg();

    self::assertSame(1, preg_match('/id="g-([a-z0-9]{4})"/', $svg, $matches));
    self::assertStringContainsString("fill=\"url(#g-{$matches[1]})\"", $svg);
    self::assertStringContainsString("xlink:href=\"#p-{$matches[1]}\"", $svg);
  }

  /**
   * testTheLinkJavascriptOfACustomPictoIsRemoved
   *
   * @return void
   */
  public function testTheLinkJavascriptOfACustomPictoIsRemoved(): void
  {
    $svg = (string) $this->mount(['keyname' => 'custom/javascript-link'])->getSvg();

    self::assertStringStartsWith('<svg aria-hidden="true" class="picto-item-svg category-custom"', $svg);
    self::assertStringNotContainsStringIgnoringCase('javascript', $svg);
    self::assertStringNotContainsString('document.domain', $svg);
    self::assertStringNotContainsString('<a', $svg);
    self::assertStringNotContainsString('href', $svg);
    self::assertStringContainsString('<g>'.str_repeat('&#039;', 24).'</g></svg>', $svg, 'The text is escaped.');
  }

  /**
   * testTheTitleOfACustomPictoIsAlwaysRemoved
   *
   * @return void
   */
  public function testTheTitleOfACustomPictoIsAlwaysRemoved(): void
  {
    self::assertStringNotContainsString('<title>', (string) $this->mount(['keyname' => 'custom/badge', 'titleRemove' => false])->getSvg());
  }

  /**
   * testTheComputedValuesAreNotProps
   * svg, src and category are computed: given to the component, they are removed by preMount() and never used.
   *
   * @return void
   */
  public function testTheComputedValuesAreNotProps(): void
  {
    $data = $this->component()->preMount(['keyname' => 'austral-picto/cog', 'svg' => '<svg onload="alert(1)"></svg>', 'src' => 'javascript:alert(1)', 'category' => 'x']);

    self::assertArrayNotHasKey('svg', $data);
    self::assertArrayNotHasKey('src', $data);
    self::assertArrayNotHasKey('category', $data);

    $component = $this->mount(['keyname' => 'unknown/cog', 'svg' => '<svg onload="alert(1)"></svg>', 'src' => 'javascript:alert(1)', 'category' => 'x']);
    self::assertNull($component->getSvg());
    self::assertNull($component->getSrc());
    self::assertNull($component->getCategory());
    self::assertFalse(new \ReflectionProperty(GraphicItem::class, 'svg')->isPublic());
    self::assertFalse(new \ReflectionProperty(GraphicItem::class, 'src')->isPublic());
    self::assertFalse(new \ReflectionProperty(GraphicItem::class, 'category')->isPublic());
  }

  public function testAnUnknownPictoIsNothing(): void
  {
    foreach ([null, 'unknown/cog', 'austral-picto-cog', 'austral-picto/unknown'] as $keyname)
    {
      $component = $this->mount(['keyname' => $keyname]);
      self::assertNull($component->getSvg());
      self::assertNull($component->getSrc());
      self::assertNull($component->getCategory());
    }
  }

  public function testTheDefaultsOfTheProps(): void
  {
    $data = $this->component()->preMount([]);

    self::assertNull($data['keyname']);
    self::assertSame('md', $data['size']);
    self::assertSame('fill', $data['theme']);
    self::assertTrue($data['titleRemove']);
    self::assertTrue($data['idReplace']);
    self::assertNull($data['class']);
    self::assertNull($data['alt']);
    self::assertSame('x', $this->component()->preMount(['data-test' => 'x'])['data-test'], 'The other attributes are kept.');
  }

  public function testTheValuesOfThePropsAreChecked(): void
  {
    $this->expectException(InvalidOptionsException::class);

    $this->component()->preMount(['size' => 'xl']);
  }

  /**
   * mount
   *
   * @param array<string, mixed> $props
   *
   * @return GraphicItem
   */
  private function mount(array $props): GraphicItem
  {
    $component = $this->component();
    $data = $component->preMount($props);
    foreach (['keyname', 'size', 'theme', 'titleRemove', 'idReplace', 'class', 'alt'] as $prop)
    {
      $component->{$prop} = $data[$prop];
      unset($data[$prop]);
    }
    $component->postMount($data);

    return $component;
  }

  private function component(): GraphicItem
  {
    $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
    $urlGenerator->method('generate')->willReturnCallback(function (string $name, array $parameters = []): string {
      $this->routes[] = [$name, $parameters];

      return '/graphic-items/icons/'.$parameters['keyname'].'.svg';
    });

    return new GraphicItem($this->kit->management(), $urlGenerator, new GraphicItemSvg($this->kit->svgSanitizer()));
  }
}
