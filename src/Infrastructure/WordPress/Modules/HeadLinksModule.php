<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Removes the links WordPress adds to every page that nothing on the site reads:
 *
 * - the shortlink, as a `<link>` and as a `Link` header;
 * - the REST API discovery, as a `<link>` and as a `Link` header (the API itself stays open);
 * - the links to the comments feed and to the extra feeds (category, tag, author, search); the main feed stays;
 * - the `X-Redirect-By: WordPress` header.
 *
 * `X-Pingback`, the RSD link and the generator are left to pollora/hornet, which owns what gives the version away.
 */
final class HeadLinksModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::HeadLinks;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->removeAction('wp_head', 'wp_shortlink_wp_head');
        $hooks->removeAction('template_redirect', 'wp_shortlink_header', 11);
        $hooks->removeAction('wp_head', 'rest_output_link_wp_head');
        $hooks->removeAction('template_redirect', 'rest_output_link_header', 11);
        $hooks->removeAction('wp_head', 'feed_links_extra', 3);
        $hooks->addFilter('feed_links_show_comments_feed', '__return_false');
        $hooks->addFilter('x_redirect_by', '__return_false');
    }
}
