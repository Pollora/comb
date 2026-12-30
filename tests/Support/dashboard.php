<?php

declare(strict_types=1);

/*
 * The doubles of WordPress the dashboard module needs, and the state they read. Loaded by the test of the module only.
 */

namespace Pollora\Comb\Tests\Support {
    final class DashboardDouble
    {
        /** @var list<string> the capabilities the current user has */
        public static array $caps = [];

        /** @var list<array{id: string, title: string, callback: callable, context: string, priority: string}> */
        public static array $widgets = [];

        /** @var list<object> */
        public static array $types = [];

        /** @var array<string, object> the counts of each post type */
        public static array $counts = [];

        public static mixed $transient = false;

        public static mixed $screen = null;

        /** @var list<object> */
        public static array $core = [];

        /** @var array<string, object> */
        public static array $plugins = [];

        /** @var array<string, object> */
        public static array $themes = [];

        public static int $limit = 0;

        public static function reset(): void
        {
            self::$caps = [];
            self::$widgets = [];
            self::$types = [];
            self::$counts = [];
            self::$transient = false;
            self::$screen = null;
            self::$core = [];
            self::$plugins = [];
            self::$themes = [];
            self::$limit = 0;
        }
    }
}

namespace Pollora\Comb\Infrastructure\WordPress\Modules {
    use Pollora\Comb\Tests\Support\DashboardDouble;

    /**
     * The post types as objects when asked, the names the unit double gives otherwise.
     *
     * @param  array<string, mixed>  $args
     * @return array<int|string, mixed>
     */
    function get_post_types(array $args = [], string $output = 'names'): array
    {
        return $output === 'objects' ? DashboardDouble::$types : \get_post_types($args);
    }
}

namespace {
    use Pollora\Comb\Tests\Support\DashboardDouble;

    if (! function_exists('wp_add_dashboard_widget')) {
        function wp_add_dashboard_widget(string $id, string $title, callable $callback, mixed $control = null, mixed $args = null, string $context = 'normal', string $priority = 'core'): void
        {
            DashboardDouble::$widgets[] = ['id' => $id, 'title' => $title, 'callback' => $callback, 'context' => $context, 'priority' => $priority];
        }

        function current_user_can(string $capability): bool
        {
            return in_array($capability, DashboardDouble::$caps, true);
        }

        function admin_url(string $path = ''): string
        {
            return 'https://example.test/wp-admin/'.$path;
        }

        function get_bloginfo(string $show = ''): string
        {
            return '7.2';
        }

        function get_site_transient(string $name): mixed
        {
            return DashboardDouble::$transient;
        }

        function wp_count_posts(string $type): object
        {
            return DashboardDouble::$counts[$type] ?? new stdClass;
        }

        function get_current_screen(): mixed
        {
            return DashboardDouble::$screen;
        }

        function get_core_updates(): array
        {
            return DashboardDouble::$core;
        }

        function get_plugin_updates(): array
        {
            return DashboardDouble::$plugins;
        }

        function get_theme_updates(): array
        {
            return DashboardDouble::$themes;
        }

        function wp_convert_hr_to_bytes(string $value): int
        {
            return DashboardDouble::$limit;
        }
    }
}
