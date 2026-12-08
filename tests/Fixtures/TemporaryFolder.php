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

namespace Austral\GraphicItemsBundle\Tests\Fixtures;

/**
 * A temporary folder of a test, for the files that cannot be kept in tests/Fixtures (links, names "." or "..").
 */
final class TemporaryFolder
{
  /**
   * @var string Path of the folder
   */
  public readonly string $path;

  /**
   * TemporaryFolder constructor
   * Creates an empty folder in the temporary folder of the system.
   */
  public function __construct()
  {
    $this->path = sys_get_temp_dir().'/austral-graphic-items-'.bin2hex(random_bytes(6));
    mkdir($this->path, 0o777, true);
  }

  /**
   * file
   * Writes a file of the folder, its folders created.
   *
   * @param string $name    path of the file in the folder
   * @param string $content
   *
   * @return string The path of the file
   */
  public function file(string $name, string $content = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"/>'): string
  {
    $path = $this->path.'/'.$name;
    if (!is_dir(\dirname($path)))
    {
      mkdir(\dirname($path), 0o777, true);
    }
    file_put_contents($path, $content);

    return $path;
  }

  /**
   * link
   * A symbolic link of the folder to a path.
   *
   * @param string $name   path of the link in the folder
   * @param string $target
   *
   * @return string The path of the link
   */
  public function link(string $name, string $target): string
  {
    $path = $this->path.'/'.$name;
    symlink($target, $path);

    return $path;
  }

  /**
   * remove
   * Removes the folder and its content (the links, never their targets).
   *
   * @return void
   */
  public function remove(): void
  {
    self::removeFolder($this->path);
  }

  /**
   * removeFolder
   *
   * @param string $folder
   *
   * @return void
   */
  private static function removeFolder(string $folder): void
  {
    foreach (scandir($folder) ?: [] as $name)
    {
      if ('.' === $name || '..' === $name)
      {
        continue;
      }
      $path = $folder.'/'.$name;
      if (is_dir($path) && !is_link($path))
      {
        self::removeFolder($path);
      }
      else
      {
        unlink($path);
      }
    }
    rmdir($folder);
  }
}
