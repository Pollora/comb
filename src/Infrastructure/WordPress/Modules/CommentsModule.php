<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use WP_Admin_Bar;
use WP_Post;

/**
 * Closes comments, and takes them out of the administration.
 *
 * Options:
 *
 * - `close` (on): comments and pings are closed on every content type but those of `keep`;
 * - `hide_ui` (on): the Comments menu, the admin bar entry, the dashboard widget and the Recent Comments widget go,
 *   and so does the comments support of every content type but those of `keep`; the Discussion settings stay;
 * - `keep` (`['product']`): the content types left alone, WooCommerce reviews by default.
 *
 * The `/wp/v2/comments` route stays: the block editor's notes use it. Off by default.
 */
final class CommentsModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Comments;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $keep = $settings->list('keep');

        if ($settings->flag('close')) {
            $close = static fn (mixed $open, mixed $post = null): bool => self::isKept($post, $keep) && (bool) $open;
            $hooks->addFilter('comments_open', $close, PHP_INT_MAX, 2);
            $hooks->addFilter('pings_open', $close, PHP_INT_MAX, 2);
        }

        if ($settings->flag('hide_ui')) {
            $hooks->addAction('init', static fn () => self::removeSupport($keep), PHP_INT_MAX, 0);
            $hooks->addAction('admin_menu', self::removeMenu(...), PHP_INT_MAX, 0);
            $hooks->addAction('admin_bar_menu', self::removeAdminBarNode(...), PHP_INT_MAX);
            $hooks->addAction('wp_dashboard_setup', self::removeDashboardWidget(...), PHP_INT_MAX, 0);
            $hooks->addAction('widgets_init', self::unregisterWidget(...), PHP_INT_MAX, 0);
        }
    }

    /**
     * Whether the post belongs to a content type that keeps its comments.
     *
     * @param  list<string>  $keep
     */
    public static function isKept(mixed $post, array $keep): bool
    {
        if ($keep === [] || ! (is_int($post) || is_numeric($post) || $post instanceof WP_Post)) {
            return false;
        }

        $type = get_post_type($post instanceof WP_Post ? $post : (int) $post);

        return is_string($type) && in_array($type, $keep, true);
    }

    /**
     * @param  list<string>  $keep
     */
    public static function removeSupport(array $keep): void
    {
        foreach (get_post_types() as $type) {
            if (is_string($type) && ! in_array($type, $keep, true)) {
                remove_post_type_support($type, 'comments');
                remove_post_type_support($type, 'trackbacks');
            }
        }
    }

    public static function removeMenu(): void
    {
        remove_menu_page('edit-comments.php');
    }

    public static function removeAdminBarNode(mixed $bar): void
    {
        if ($bar instanceof WP_Admin_Bar) {
            $bar->remove_node('comments');
        }
    }

    public static function removeDashboardWidget(): void
    {
        remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
    }

    public static function unregisterWidget(): void
    {
        unregister_widget('WP_Widget_Recent_Comments');
    }
}
