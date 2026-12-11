<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use WP_Query;

/**
 * Stops the site from being embedded elsewhere: no `/embed/` page, no oEmbed discovery link, no post the oEmbed
 * endpoint will describe, and no host script.
 *
 * The site can still embed others (YouTube, another WordPress): the consumer side and the `oembed/1.0/proxy` route the
 * editor uses are left alone. Off by default.
 */
final class EmbedsModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Embeds;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->removeAction('wp_head', 'wp_oembed_add_discovery_links', 4);
        $hooks->removeAction('wp_head', 'wp_oembed_add_discovery_links');
        $hooks->removeAction('wp_head', 'wp_oembed_add_host_js');
        $hooks->removeFilter('embed_oembed_html', 'wp_maybe_enqueue_oembed_host_js');
        $hooks->addFilter('is_post_embeddable', '__return_false');
        $hooks->addAction('wp', self::notFound(...));
    }

    /**
     * Answers an `/embed/` page with a 404: the embed template does not ask whether the post may be embedded.
     */
    public static function notFound(): void
    {
        global $wp_query;

        if (! $wp_query instanceof WP_Query || ! $wp_query->is_embed()) {
            return;
        }

        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}
