<?php

declare(strict_types=1);

namespace Actualizer\SuluPasskey\Tests\Application;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A user checker of an application that refuses accounts after the credentials were checked, the way an expired account
 * is refused. Users whose name starts with the prefix are refused.
 */
final class PostAuthUserChecker implements UserCheckerInterface
{
    public const string REFUSED_PREFIX = 'expired-';

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (str_starts_with($user->getUserIdentifier(), self::REFUSED_PREFIX)) {
            throw new CustomUserMessageAccountStatusException('The account has expired.');
        }
    }
}
