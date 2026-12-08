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

use Psr\Cache\CacheItemInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\CallbackInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * A cache.system of test: an ArrayAdapter that counts the values computed (the cache misses) and keeps the keys
 * asked.
 */
final class CountingCache implements CacheInterface
{
  /**
   * @var int Number of values computed by the callbacks
   */
  public int $computed = 0;

  /**
   * @var list<string> Keys asked, in order
   */
  public array $keys = [];

  /**
   * @var ArrayAdapter
   */
  private ArrayAdapter $adapter;

  /**
   * CountingCache constructor
   */
  public function __construct()
  {
    // storeSerialized: the values must survive a serialization, as in a real cache.system
    $this->adapter = new ArrayAdapter(0, true);
  }

  /**
   * get
   * The value of the cache, computed by the callback when the key is missing.
   *
   * @template T
   *
   * @param string                                                                                          $key
   * @param (callable(CacheItemInterface, bool): T)|(callable(ItemInterface, bool): T)|CallbackInterface<T> $callback
   * @param float|null                                                                                      $beta
   * @param array<mixed>|null                                                                               $metadata
   *
   * @return T
   */
  public function get(string $key, callable $callback, ?float $beta = null, ?array &$metadata = null): mixed
  {
    $this->keys[] = $key;

    return $this->adapter->get($key, function (ItemInterface $item, bool &$save) use ($callback): mixed {
      ++$this->computed;

      return $callback($item, $save);
    }, $beta, $metadata);
  }

  /**
   * {@inheritDoc}
   */
  public function delete(string $key): bool
  {
    return $this->adapter->delete($key);
  }

  /**
   * clear
   * Empties the cache, as cache:clear.
   *
   * @return void
   */
  public function clear(): void
  {
    $this->adapter->clear();
  }
}
