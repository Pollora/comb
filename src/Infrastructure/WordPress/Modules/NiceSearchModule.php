<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Search\NiceSearchRedirect;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use WP_Rewrite;

/**
 * Moves a plain search (`/?s=terms`) to its pretty URL (`/search/terms/`) with a permanent redirect, and tells Yoast
 * SEO to advertise that URL. Needs pretty permalinks; does nothing without them.
 *
 * Off by default: forms that submit other parameters keep their URL, but caches and analytics see a new URL.
 */
final class NiceSearchModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::NiceSearch;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addAction('template_redirect', self::redirect(...), 1, 0);
        $hooks->addFilter('wpseo_json_ld_search_url', self::searchUrlTemplate(...));
    }

    public static function redirect(): void
    {
        $target = self::target();

        if ($target !== null && wp_safe_redirect($target, 301, 'Comb')) {
            exit;
        }
    }

    /**
     * Where the current request should go, or null when it should stay.
     */
    public static function target(): ?string
    {
        global $wp_rewrite;

        if (is_admin() || ! is_search() || ! $wp_rewrite instanceof WP_Rewrite || $wp_rewrite->get_search_permastruct() === '') {
            return null;
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $uri = is_string($uri) ? $uri : '';
        $path = (string) parse_url($uri, PHP_URL_PATH);
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

        return NiceSearchRedirect::applies($path, $query, $wp_rewrite->search_base) ? get_search_link() : null;
    }

    /**
     * The search URL template Yoast SEO prints in its structured data.
     */
    public static function searchUrlTemplate(): string
    {
        global $wp_rewrite;

        $base = $wp_rewrite instanceof WP_Rewrite ? $wp_rewrite->search_base : 'search';

        return home_url('/'.$base.'/{search_term_string}');
    }
}
