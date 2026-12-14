<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Turns off the random content redirect of WordPress 7.2 (`/random/`, `/random/category/x/`, `?random=1`).
 *
 * An anonymous visitor could otherwise run an `ORDER BY RAND()` query on every visit, on a response no cache keeps.
 * The filter removes the rewrite rules as well, once they are generated again: the package flushes them when the
 * module is turned on or off. The base of the URL follows the language of the site and the `wp_random_base` option,
 * which is why a server rule on `/random/` would not do.
 */
final class RandomContentModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::RandomContent;
    }

    public function isSupported(): bool
    {
        return function_exists('wp_is_random_content_redirect_enabled');
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addFilter('wp_enable_random_content_redirect', '__return_false', PHP_INT_MAX);
    }
}
