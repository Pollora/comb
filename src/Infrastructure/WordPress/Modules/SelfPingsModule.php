<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Ping\InternalLinks;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Keeps a post from sending pingbacks to the site itself: WordPress 7.1 and later approve them on their own, and the
 * site ends up with comments from itself under its posts. Pingbacks to other sites are still sent.
 */
final class SelfPingsModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::SelfPings;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addAction('pre_ping', self::dropInternalLinks(...));
    }

    /**
     * Removes the links to the site from the list `pingback()` is about to ping. The list is passed by reference.
     *
     * @param  array<mixed>  $links
     */
    public static function dropInternalLinks(array &$links): void
    {
        $links = (new InternalLinks(home_url()))->external($links);
    }
}
