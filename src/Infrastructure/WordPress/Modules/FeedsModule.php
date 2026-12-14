<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Turns the RSS, RDF and Atom feeds off, comments feeds included, and removes the links to them.
 *
 * WordPress itself then answers a feed URL with a 404 (`do_feed()` finds no template): nothing is redirected.
 * Off by default: aggregators and podcast apps read the feeds.
 */
final class FeedsModule implements Module
{
    /** The feed formats WordPress serves, and the priority of their template. */
    private const array FORMATS = ['rdf', 'rss', 'rss2', 'atom'];

    public function key(): ModuleKey
    {
        return ModuleKey::Feeds;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        foreach (self::FORMATS as $format) {
            $hooks->removeAction('do_feed_'.$format, 'do_feed_'.$format);
        }

        $hooks->removeAction('wp_head', 'feed_links', 2);
        $hooks->removeAction('wp_head', 'feed_links_extra', 3);
        $hooks->addFilter('feed_links_show_posts_feed', '__return_false');
        $hooks->addFilter('feed_links_show_comments_feed', '__return_false');
    }
}
