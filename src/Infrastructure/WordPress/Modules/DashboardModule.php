<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Dashboard\Meter;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\DashboardWidgets;

/**
 * Four widgets for the dashboard, in the look of the cards of the administration, and the typography of its boxes.
 * They are boxes of WordPress, so they move, hide and show from Screen Options like the others.
 *
 * Options, all on once the module is:
 *
 * - `style`: the titles of the boxes of the dashboard are one size, a little bolder.
 * - `quick_actions`: a grid of shortcuts (new post, new page, upload media, moderate comments, view the site,
 *   settings), each one shown to the users who may do it.
 * - `updates`: the updates that wait (WordPress, plugins, themes) with the version they go from and to, and the number
 *   in the title; `updates_shown` (5) is how many are listed. Shown to the users who may update.
 * - `server_health`: the versions of WordPress and PHP, the memory in use against its limit, the disk space. Shown to
 *   administrators only.
 * - `content`: the content types with how many entries are published, drafts and scheduled.
 *
 * The texts come in seven languages; `labels` gives, for a text, the one to show in each locale, as for the menu.
 * Pure rendering, printed on the dashboard only. Off by default.
 */
final class DashboardModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Dashboard;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addAction('wp_dashboard_setup', static function () use ($settings): void {
            $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';
            $labels = $settings->labels('labels');
            $t = static fn (string $text): string => Labels::text($text, $labels, $locale);

            if ($settings->flag('quick_actions')) {
                wp_add_dashboard_widget('comb_quick_actions', DashboardWidgets::title($t('Quick Actions')), static function () use ($t): void {
                    echo DashboardWidgets::tiles(self::tiles($t));
                }, null, null, 'normal', 'high');
            }

            if ($settings->flag('updates') && current_user_can('update_core')) {
                $items = self::updates();
                $title = DashboardWidgets::title($t('Pending Updates'), DashboardWidgets::badge(count($items), 'warn'));
                wp_add_dashboard_widget('comb_updates', $title, static function () use ($t, $settings, $items): void {
                    echo DashboardWidgets::updates($items, max(1, $settings->int('updates_shown')), [
                        'check' => $t('Check for updates'),
                        'all' => $t('View all updates'),
                        'checkUrl' => admin_url('update-core.php?force-check=1'),
                        'allUrl' => admin_url('update-core.php'),
                        'none' => $t('Everything is up to date'),
                    ]);
                }, null, null, 'side', 'high');
            }

            if ($settings->flag('server_health') && current_user_can('manage_options')) {
                wp_add_dashboard_widget('comb_server', DashboardWidgets::title($t('Server Health')), static function () use ($t): void {
                    echo self::server($t);
                }, null, null, 'side');
            }

            if ($settings->flag('content')) {
                wp_add_dashboard_widget('comb_content', DashboardWidgets::title($t('Content')), static function () use ($t): void {
                    echo DashboardWidgets::content(self::counts(), ['published' => $t('Published'), 'draft' => $t('Drafts'), 'future' => $t('Scheduled')]);
                });
            }
        }, 10, 0);

        $hooks->addAction('admin_print_styles', static function () use ($settings): void {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;

            if ($screen === null || $screen->id !== 'dashboard') {
                return;
            }

            $widgets = $settings->flag('quick_actions') || $settings->flag('updates') || $settings->flag('server_health') || $settings->flag('content');
            $css = DashboardWidgets::css($widgets, $settings->flag('style'));

            if ($css !== '') {
                echo '<style id="comb-dashboard">'.$css.'</style>';
            }
        }, 10, 0);
    }

    /**
     * The shortcuts the current user may use.
     *
     * @param  callable(string): string  $t
     * @return list<array{label: string, url: string, icon: string}>
     */
    private static function tiles(callable $t): array
    {
        $tiles = [];

        foreach (self::shortcuts() as $shortcut) {
            if (current_user_can($shortcut['cap'])) {
                $tiles[] = ['label' => $t($shortcut['label']), 'url' => $shortcut['url'], 'icon' => $shortcut['icon']];
            }
        }

        return $tiles;
    }

    /**
     * Every shortcut, with the capability it asks for.
     *
     * @return list<array{cap: string, label: string, url: string, icon: string}>
     */
    private static function shortcuts(): array
    {
        return [
            ['cap' => 'edit_posts', 'label' => 'New post', 'url' => admin_url('post-new.php'), 'icon' => 'edit'],
            ['cap' => 'edit_pages', 'label' => 'New page', 'url' => admin_url('post-new.php?post_type=page'), 'icon' => 'admin-page'],
            ['cap' => 'upload_files', 'label' => 'Upload media', 'url' => admin_url('media-new.php'), 'icon' => 'admin-media'],
            ['cap' => 'moderate_comments', 'label' => 'Moderate comments', 'url' => admin_url('edit-comments.php?comment_status=moderated'), 'icon' => 'admin-comments'],
            ['cap' => 'read', 'label' => 'View site', 'url' => home_url('/'), 'icon' => 'external'],
            ['cap' => 'manage_options', 'label' => 'Settings', 'url' => admin_url('options-general.php'), 'icon' => 'admin-generic'],
        ];
    }

    /**
     * The updates that wait: WordPress first, then the plugins, then the themes.
     *
     * @return list<array{name: string, from: string, to: string, icon: string}>
     */
    private static function updates(): array
    {
        $items = [];

        foreach (function_exists('get_core_updates') ? (array) get_core_updates() : [] as $update) {
            if (self::str(self::prop($update, 'response')) === 'upgrade') {
                $items[] = ['name' => 'WordPress', 'from' => self::str(get_bloginfo('version')), 'to' => self::str(self::prop($update, 'current')), 'icon' => 'wordpress'];
                break;
            }
        }

        if (current_user_can('update_plugins') && function_exists('get_plugin_updates')) {
            foreach (get_plugin_updates() as $plugin) {
                $items[] = ['name' => self::str(self::prop($plugin, 'Name')), 'from' => self::str(self::prop($plugin, 'Version')), 'to' => self::str(self::prop(self::prop($plugin, 'update'), 'new_version')), 'icon' => 'admin-plugins'];
            }
        }

        if (current_user_can('update_themes') && function_exists('get_theme_updates')) {
            $offers = self::prop(get_site_transient('update_themes'), 'response');

            foreach (get_theme_updates() as $stylesheet => $theme) {
                $offer = is_array($offers) && is_array($offers[$stylesheet] ?? null) ? $offers[$stylesheet] : [];
                $items[] = ['name' => self::str($theme->get('Name')), 'from' => self::str($theme->get('Version')), 'to' => self::str($offer['new_version'] ?? ''), 'icon' => 'admin-appearance'];
            }
        }

        return $items;
    }

    /**
     * A property of an object WordPress hands over untyped; null when it is not an object or has no such property.
     */
    private static function prop(mixed $object, string $name): mixed
    {
        return is_object($object) ? (get_object_vars($object)[$name] ?? null) : null;
    }

    private static function str(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }

    private static function num(mixed $value): int
    {
        return is_int($value) || (is_string($value) && is_numeric($value)) ? (int) $value : 0;
    }

    /**
     * The versions and the gauges. The memory is left out when PHP sets no limit, the disk when it cannot be read.
     *
     * @param  callable(string): string  $t
     */
    private static function server(callable $t): string
    {
        $facts = [['label' => 'WordPress', 'value' => self::str(get_bloginfo('version'))], ['label' => 'PHP', 'value' => PHP_VERSION]];
        $meters = [];
        $limit = function_exists('wp_convert_hr_to_bytes') ? wp_convert_hr_to_bytes((string) ini_get('memory_limit')) : 0;

        if ($limit > 0) {
            $meters[] = ['label' => $t('Memory'), 'meter' => new Meter(memory_get_usage(true), $limit)];
        }

        $path = defined('ABSPATH') ? ABSPATH : '/';
        $free = function_exists('disk_free_space') ? @disk_free_space($path) : false;
        $total = function_exists('disk_total_space') ? @disk_total_space($path) : false;

        if (is_float($free) && is_float($total) && $total > 0) {
            $meters[] = ['label' => $t('Disk space'), 'meter' => new Meter((int) ($total - $free), (int) $total)];
        }

        return DashboardWidgets::server($facts, $meters);
    }

    /**
     * How many entries each content type the user can edit holds.
     *
     * @return list<array{label: string, url: string, published: int, draft: int, future: int}>
     */
    private static function counts(): array
    {
        $rows = [];

        foreach (get_post_types(['show_ui' => true, 'public' => true], 'objects') as $type) {
            if ($type->name === 'attachment' || ! current_user_can(self::str(self::prop($type->cap, 'edit_posts')))) {
                continue;
            }

            $count = wp_count_posts($type->name);
            $rows[] = [
                'label' => self::str(self::prop($type->labels, 'name')),
                'url' => admin_url('edit.php?post_type='.$type->name),
                'published' => self::num(self::prop($count, 'publish')),
                'draft' => self::num(self::prop($count, 'draft')),
                'future' => self::num(self::prop($count, 'future')),
            ];
        }

        return array_slice($rows, 0, 8);
    }
}
