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

namespace Austral\GraphicItemsBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Austral GraphicItems Bundle.
 *
 * Its resources follow the structure recommended by Symfony, at the root of the package: config/, templates/,
 * translations/ and assets/ (scripts of the selector of the admin, built by the project with encore.mjs).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralGraphicItemsBundle extends Bundle
{
  /**
   * {@inheritDoc}
   */
  public function getPath(): string
  {
    // Modern structure: config/, templates/, translations/ and assets/ are at the root of the bundle
    return \dirname(__DIR__);
  }
}
