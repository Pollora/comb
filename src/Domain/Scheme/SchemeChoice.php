<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Scheme;

/**
 * Which admin colour scheme a user gets.
 *
 * WordPress stores the scheme of a user when the account is created, and stores the one it calls "Default" like any
 * other, so a user who never chose looks the same as one who chose it. The scheme of the package replaces the core
 * default for both, unless the user was seen picking the core default after the package was there.
 */
final class SchemeChoice
{
    /**
     * @param  string  $stored  the scheme stored for the user, empty when there is none
     * @param  string  $coreDefault  the scheme core calls the default: the one it stores for a new user
     * @param  string  $scheme  the scheme of the package
     * @param  bool  $pickedCoreDefault  whether the user picked the core default themselves
     */
    public static function resolve(string $stored, string $coreDefault, string $scheme, bool $pickedCoreDefault): string
    {
        if ($pickedCoreDefault) {
            return $stored;
        }

        return $stored === '' || $stored === $coreDefault ? $scheme : $stored;
    }
}
