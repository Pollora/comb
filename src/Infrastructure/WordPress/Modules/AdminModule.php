<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use WP_Admin_Bar;

/**
 * Lightens the WordPress administration: the dashboard, the footer, what the login screen preloads, the admin bar.
 *
 * Options, each on except `admin_bar`:
 *
 * - `dashboard`: the "WordPress Events and News" widget (a request to wordpress.org each time it loads) and the
 *   welcome panel go. The other widgets stay;
 * - `footer`: the "Thank you for creating with WordPress" text and the version and update notice go. The Updates
 *   screen still tells about updates;
 * - `prefetch`: WordPress 7.2 prefetches the assets of the administration from the login screen and from the
 *   dashboard and the lists of content (to speed up the next click). Off, the first screen after a login is a
 *   little slower and the login page is lighter;
 * - `post_by_email`: the "Post via email" settings, which almost no site uses (and already off on a multisite);
 * - `wp_logo`: the WordPress menu at the left of the admin bar (About WordPress, the wordpress.org links). It goes
 *   from the administration and from the site;
 * - `available_tools`: the first entry of the Tools menu, "Available Tools", goes from the menu. Import, Export and
 *   Site Health stay, and the screen itself stays reachable by its address;
 * - `admin_bar` (off): the admin bar is hidden on the site for everyone. It stays in the administration, which
 *   needs it. Editors lose the shortcuts it gives them on the front end.
 *
 * The Heartbeat is left alone: it keeps the editing locks, the autosave and the session alive. Off by default.
 */
final class AdminModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Admin;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if ($settings->flag('dashboard')) {
            $hooks->addAction('wp_dashboard_setup', self::removeDashboardWidgets(...), PHP_INT_MAX, 0);
            // The panel is hooked by the administration files, which are not loaded yet: remove it once they are.
            $hooks->addAction('admin_init', self::removeWelcomePanel(...), PHP_INT_MAX, 0);
        }

        if ($settings->flag('footer')) {
            $hooks->addFilter('admin_footer_text', '__return_empty_string', PHP_INT_MAX);
            $hooks->addFilter('update_footer', '__return_empty_string', PHP_INT_MAX);
        }

        if ($settings->flag('prefetch')) {
            // Supported or not, an empty list prints nothing, and a WordPress without the filter ignores it.
            $hooks->addFilter('wp_prefetch_admin_assets', '__return_empty_array', PHP_INT_MAX);
        }

        if ($settings->flag('post_by_email')) {
            $hooks->addFilter('enable_post_by_email_configuration', '__return_false', PHP_INT_MAX);
        }

        if ($settings->flag('wp_logo')) {
            $hooks->addAction('admin_bar_menu', self::removeWpLogo(...), PHP_INT_MAX);
        }

        if ($settings->flag('available_tools')) {
            $hooks->addAction('admin_menu', self::removeAvailableTools(...), PHP_INT_MAX, 0);
        }

        if ($settings->flag('admin_bar')) {
            $hooks->addFilter('show_admin_bar', self::hideOnTheSite(...), PHP_INT_MAX);
        }
    }

    /**
     * Takes the Events and News widget off the dashboard, so that nothing asks wordpress.org for it.
     */
    public static function removeDashboardWidgets(): void
    {
        remove_meta_box('dashboard_primary', 'dashboard', 'side');
    }

    public static function removeWelcomePanel(): void
    {
        remove_action('welcome_panel', 'wp_welcome_panel');
    }

    /**
     * Takes the "Available Tools" entry off the Tools menu: the menu then opens on its next entry.
     */
    public static function removeAvailableTools(): void
    {
        remove_submenu_page('tools.php', 'tools.php');
    }

    /**
     * Takes the WordPress menu off the admin bar.
     */
    public static function removeWpLogo(mixed $bar): void
    {
        if ($bar instanceof WP_Admin_Bar) {
            $bar->remove_node('wp-logo');
        }
    }

    /**
     * The admin bar is hidden on the site; in the administration it is left as it was.
     */
    public static function hideOnTheSite(mixed $show): mixed
    {
        return is_admin() ? $show : false;
    }
}
