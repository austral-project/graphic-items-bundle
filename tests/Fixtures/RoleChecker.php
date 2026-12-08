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

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * An authorization checker of test: the roles of the user are set by the test.
 */
final class RoleChecker implements AuthorizationCheckerInterface
{
  /**
   * @var list<string> Roles of the user
   */
  public array $roles = [];

  /**
   * @var list<mixed> Attributes asked, in order
   */
  public array $asked = [];

  /**
   * RoleChecker constructor
   *
   * @param list<string> $roles
   */
  public function __construct(array $roles = [])
  {
    $this->roles = $roles;
  }

  /**
   * {@inheritDoc}
   */
  public function isGranted(mixed $attribute, mixed $subject = null): bool
  {
    $this->asked[] = $attribute;

    return \in_array($attribute, $this->roles, true);
  }
}
