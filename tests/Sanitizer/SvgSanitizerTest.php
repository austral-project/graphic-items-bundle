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

namespace Austral\GraphicItemsBundle\Tests\Sanitizer;

use Austral\GraphicItemsBundle\Sanitizer\SvgAttributeSanitizer;
use Austral\GraphicItemsBundle\Sanitizer\SvgSanitizer;
use Austral\GraphicItemsBundle\Tests\Fixtures\CountingCache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The cleaning of the SVG of the custom pictos: an allow list of the elements and of the attributes of SVG, the
 * references limited to the fragments of the SVG (#id), the result in cache.system.
 */
final class SvgSanitizerTest extends TestCase
{
  /**
   * @var CountingCache
   */
  private CountingCache $cache;

  /**
   * @var SvgSanitizer
   */
  private SvgSanitizer $sanitizer;

  /**
   * @var list<string> Temporary files of the test
   */
  private array $files = [];

  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    $this->cache = new CountingCache();
    $this->sanitizer = new SvgSanitizer($this->cache);
  }

  /**
   * tearDown
   *
   * @return void
   */
  protected function tearDown(): void
  {
    foreach ($this->files as $file)
    {
      if (is_file($file))
      {
        unlink($file);
      }
    }
  }

  /**
   * removedContents
   *
   * @return iterable<string, array{string, list<string>}> SVG, then the texts that are not in the SVG cleaned
   */
  public static function removedContents(): iterable
  {
    yield 'script' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="1"/></svg>', ['<script', 'alert']];
    yield 'script with xlink:href' => ['<svg xmlns="http://www.w3.org/2000/svg"><script xlink:href="https://evil.example/x.js"/><rect width="1"/></svg>', ['<script', 'evil.example']];
    yield 'foreignObject' => ['<svg xmlns="http://www.w3.org/2000/svg"><foreignObject width="10" height="10"><iframe src="https://evil.example"></iframe><div>text</div></foreignObject><rect width="1"/></svg>', ['foreignobject', '<iframe', '<div', 'evil.example']];
    yield 'style element' => ['<svg xmlns="http://www.w3.org/2000/svg"><style>rect { fill: url(https://evil.example/x) }</style><rect width="1"/></svg>', ['<style', 'evil.example']];
    yield 'event attributes' => ['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="1" onclick="alert(2)" onmouseover="alert(3)" onfocusin="alert(4)"/></svg>', ['onload', 'onclick', 'onmouseover', 'onfocusin', 'alert']];
    yield 'href javascript:' => ['<svg xmlns="http://www.w3.org/2000/svg"><use href="javascript:alert(1)"/></svg>', ['javascript', 'href']];
    yield 'href javascript: with spaces and case' => ['<svg xmlns="http://www.w3.org/2000/svg"><use href=" JaVaScRiPt:alert(1)"/></svg>', ['javascript', 'href']];
    yield 'xlink:href javascript:' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="javascript:alert(1)"/></svg>', ['javascript', 'xlink:href']];
    yield 'href data:' => ['<svg xmlns="http://www.w3.org/2000/svg"><use href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4="/></svg>', ['data:', 'href']];
    yield 'xlink:href data:' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4="/></svg>', ['data:', 'xlink:href']];
    yield 'external href' => ['<svg xmlns="http://www.w3.org/2000/svg"><use href="https://evil.example/sprite.svg#icon"/></svg>', ['evil.example', 'href']];
    yield 'external url() of an attribute' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" fill="url(https://evil.example/x#g)"/></svg>', ['evil.example', 'fill']];
    yield 'external url() of a style' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="fill: url(\'//evil.example/x\')"/></svg>', ['evil.example', 'style']];
    yield 'url() hidden by a comment' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="fill: u/**/rl(https://evil.example/x)"/></svg>', ['evil.example', 'style']];
    yield 'expression() of a style' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="width: expression(alert(1))"/></svg>', ['expression', 'style']];
    yield '@import of a style' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="@import \'x.css\'"/></svg>', ['@import', 'style']];
    yield 'url() hidden by an escape of a style' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="fill:u\\72l(https://evil.example/x)"/></svg>', ['evil.example', 'style']];
    yield 'url() hidden by an escape of an attribute' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" fill="u\\72l(https://evil.example/x)"/></svg>', ['evil.example', 'fill']];
    yield 'url() between the comments of two strings' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="font-family:\'/*\';mask:url(https://evil.example/x);marker:\'*/\'"/></svg>', ['evil.example', 'style']];
    yield 'image-set() of a style' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" style="mask:image-set(\'https://evil.example/x\' 1x)"/></svg>', ['evil.example', 'style']];
    yield 'style over the page' => ['<svg xmlns="http://www.w3.org/2000/svg" style="POSITION :fixed;inset:0;z-index:99999;margin:-9px;pointer-events:all;--x:1"><rect width="1"/></svg>', ['style', 'fixed', 'z-index']];
    yield 'link' => ['<svg xmlns="http://www.w3.org/2000/svg"><a href="https://evil.example"><rect width="1"/></a></svg>', ['<a', 'evil.example']];
    yield 'image' => ['<svg xmlns="http://www.w3.org/2000/svg"><image href="https://evil.example/x.png"/></svg>', ['<image', 'evil.example']];
    yield 'animation of a reference' => ['<svg xmlns="http://www.w3.org/2000/svg"><a><animate attributeName="href" to="javascript:alert(1)"/><rect width="1"/></a></svg>', ['<animate', 'javascript']];
    yield 'title and comment' => ['<svg xmlns="http://www.w3.org/2000/svg"><title>Title</title><!-- comment --><rect width="1"/></svg>', ['<title', 'Title', 'comment']];
  }

  /**
   * testTheDangerousContentsAreRemoved
   *
   * @param string       $svg
   * @param list<string> $removed
   *
   * @return void
   */
  #[DataProvider('removedContents')]
  public function testTheDangerousContentsAreRemoved(string $svg, array $removed): void
  {
    $clean = $this->sanitizer->sanitize($svg);

    self::assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $clean);
    foreach ($removed as $text)
    {
      self::assertStringNotContainsStringIgnoringCase($text, $clean);
    }
  }

  /**
   * testTheReferencesToTheSvgItselfAreKept
   *
   * @return void
   */
  public function testTheReferencesToTheSvgItselfAreKept(): void
  {
    $clean = $this->sanitizer->sanitize(
      '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10">'
      .'<defs><linearGradient id="g"><stop offset="0" stop-color="#000"/></linearGradient><path id="p" d="M0 0h10"/></defs>'
      .'<use xlink:href="#p"/><use href="#p"/><rect width="10" height="10" fill="url(#g)" style="fill: url(\'#g\')"/>'
      .'</svg>'
    );

    self::assertStringContainsString('xlink:href="#p"', $clean);
    self::assertStringContainsString('href="#p"', $clean);
    self::assertStringContainsString('fill="url(#g)"', $clean);
    self::assertStringContainsString('style="fill: url(&#039;#g&#039;)"', $clean);
    self::assertStringContainsString('id="g"', $clean);
    self::assertStringContainsString('<path id="p" d="M0 0h10"></path>', $clean);
  }

  /**
   * testTheNamesAreWrittenInLowerCase
   * The SVG is parsed as HTML (inline SVG): the parser of the browsers turns the names back into SVG names.
   *
   * @return void
   */
  public function testTheNamesAreWrittenInLowerCase(): void
  {
    $clean = $this->sanitizer->sanitize('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><linearGradient id="g"/><rect width="1"/></svg>');

    self::assertSame('<svg xmlns="http://www.w3.org/2000/svg" viewbox="0 0 10 10"><lineargradient id="g"></lineargradient><rect width="1"></rect></svg>', $clean);
  }

  /**
   * drawingStyles
   *
   * @return iterable<string, array{string, string}> style written by a drawing software, then the one kept
   */
  public static function drawingStyles(): iterable
  {
    $illustrator = 'fill-rule:evenodd;clip-rule:evenodd;fill:#E30613;stroke:#1D1D1B;stroke-width:2;stroke-miterlimit:10';
    yield 'Illustrator' => [$illustrator, $illustrator];
    yield 'Illustrator, root' => ['enable-background:new 0 0 24 24;', 'enable-background:new 0 0 24 24'];
    yield 'Figma, mask' => ['mask-type:luminance', 'mask-type:luminance'];
    yield 'Figma, blend mode' => ['mix-blend-mode:multiply', 'mix-blend-mode:multiply'];
    yield 'Inkscape' => [
      'display:inline;opacity:1;fill:url(#g);fill-opacity:1;stroke:none;stroke-dasharray:none;paint-order:markers;font-family:sans-serif;-inkscape-font-specification:sans-serif',
      'display:inline;opacity:1;fill:url(#g);fill-opacity:1;stroke:none;stroke-dasharray:none;paint-order:markers;font-family:sans-serif',
    ];
    yield 'with another property' => ['fill: red; position: fixed; stroke: blue', 'fill: red; stroke: blue'];
  }

  /**
   * testTheStyleOfTheDrawingIsKept
   *
   * @param string $style
   * @param string $kept
   *
   * @return void
   */
  #[DataProvider('drawingStyles')]
  public function testTheStyleOfTheDrawingIsKept(string $style, string $kept): void
  {
    $clean = $this->sanitizer->sanitize("<svg xmlns=\"http://www.w3.org/2000/svg\"><g style=\"{$style}\"></g></svg>");

    self::assertSame("<svg xmlns=\"http://www.w3.org/2000/svg\"><g style=\"{$kept}\"></g></svg>", $clean);
  }

  /**
   * testATooLongSvgIsRefusedNotCut
   *
   * @return void
   */
  public function testATooLongSvgIsRefusedNotCut(): void
  {
    $start = '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1"/>';
    $longest = $start.str_repeat(' ', SvgSanitizer::MAX_LENGTH - \strlen($start) - 6).'</svg>';

    self::assertStringContainsString('<rect', $this->sanitizer->sanitize($longest));
    self::assertSame('', $this->sanitizer->sanitize(' '.$longest));
    self::assertNull($this->sanitizer->sanitizeFile($this->file(' '.$longest)));
  }

  /**
   * testNothingIsKeptOfAContentThatIsNotSvg
   *
   * @return void
   */
  public function testNothingIsKeptOfAContentThatIsNotSvg(): void
  {
    self::assertSame('', $this->sanitizer->sanitize('<script>alert(1)</script>'));
    self::assertSame('', $this->sanitizer->sanitize(''));
  }

  /**
   * testTheAttributeSanitizer
   *
   * @return void
   */
  public function testTheAttributeSanitizer(): void
  {
    $sanitizer = new SvgAttributeSanitizer();
    $config = new HtmlSanitizerConfig();

    self::assertNull($sanitizer->getSupportedElements(), 'Every element.');
    self::assertNull($sanitizer->getSupportedAttributes(), 'Every attribute.');
    self::assertSame('#id', $sanitizer->sanitizeAttribute('use', 'href', '#id', $config));
    self::assertSame('#id', $sanitizer->sanitizeAttribute('use', 'xlink:href', '#id', $config));
    self::assertNull($sanitizer->sanitizeAttribute('use', 'href', 'javascript:alert(1)', $config));
    self::assertNull($sanitizer->sanitizeAttribute('use', 'xlink:href', 'data:image/png;base64,AAAA', $config));
    self::assertNull($sanitizer->sanitizeAttribute('use', 'href', 'sprite.svg#id', $config));
    self::assertSame('url(#g)', $sanitizer->sanitizeAttribute('rect', 'fill', 'url(#g)', $config));
    self::assertSame('url("#g")', $sanitizer->sanitizeAttribute('rect', 'fill', 'url("#g")', $config));
    self::assertNull($sanitizer->sanitizeAttribute('rect', 'fill', 'url(https://evil.example/x)', $config));
    self::assertNull($sanitizer->sanitizeAttribute('rect', 'fill', 'URL( data:x )', $config));
    self::assertNull($sanitizer->sanitizeAttribute('rect', 'style', 'background: java script:alert(1)', $config));
    self::assertSame('red', $sanitizer->sanitizeAttribute('rect', 'fill', 'red', $config));
  }

  /**
   * testTheSvgOfAFileIsCleanedOnceThenReadFromTheCache
   *
   * @return void
   */
  public function testTheSvgOfAFileIsCleanedOnceThenReadFromTheCache(): void
  {
    $path = $this->file('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="1"/></svg>');

    $clean = $this->sanitizer->sanitizeFile($path);
    self::assertSame('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1"></rect></svg>', $clean);
    self::assertSame(1, $this->cache->computed);
    self::assertStringStartsWith('austral_graphic_items.svg.', $this->cache->keys[0]);

    self::assertSame($clean, $this->sanitizer->sanitizeFile($path));
    self::assertSame($clean, new SvgSanitizer($this->cache)->sanitizeFile($path), 'Read from cache.system by another request.');
    self::assertSame(1, $this->cache->computed);
  }

  /**
   * testAFileChangedIsCleanedAgain
   * The key of the cache has the time of modification and the size of the file.
   *
   * @return void
   */
  public function testAFileChangedIsCleanedAgain(): void
  {
    $path = $this->file('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1"/></svg>');
    $this->sanitizer->sanitizeFile($path);

    file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"><circle r="1"/></svg>');
    touch($path, time() + 10);
    clearstatcache();

    self::assertSame('<svg xmlns="http://www.w3.org/2000/svg"><circle r="1"></circle></svg>', $this->sanitizer->sanitizeFile($path));
    self::assertSame(2, $this->cache->computed);
    self::assertNotSame($this->cache->keys[0], $this->cache->keys[1]);
  }

  /**
   * testAFileWithoutSvgIsNull
   *
   * @return void
   */
  public function testAFileWithoutSvgIsNull(): void
  {
    self::assertNull($this->sanitizer->sanitizeFile('/does/not/exist.svg'));
    self::assertNull($this->sanitizer->sanitizeFile(sys_get_temp_dir()), 'A folder.');
    self::assertNull($this->sanitizer->sanitizeFile($this->file('<script>alert(1)</script>')), 'Nothing of SVG once cleaned.');
    self::assertNull($this->sanitizer->sanitizeFile($this->file('')));
  }

  /**
   * file
   * A temporary file, removed after the test.
   *
   * @param string $content
   *
   * @return string
   */
  private function file(string $content): string
  {
    $path = (string) tempnam(sys_get_temp_dir(), 'austral-svg-');
    file_put_contents($path, $content);
    $this->files[] = $path;

    return $path;
  }
}
