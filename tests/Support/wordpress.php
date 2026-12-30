<?php

declare(strict_types=1);

/*
 * Doubles of the WordPress functions and classes the adapters call, for the unit suite. Their state is in Wp.
 */

namespace {
    use Pollora\Comb\Tests\Support\Wp;

    function add_action(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): true
    {
        Wp::$calls[] = ['add_action', $hook, $callback, $priority, $acceptedArgs];

        return true;
    }

    function add_filter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): true
    {
        Wp::$calls[] = ['add_filter', $hook, $callback, $priority, $acceptedArgs];

        return true;
    }

    function remove_action(string $hook, callable|string $callback, int $priority = 10): bool
    {
        Wp::$calls[] = ['remove_action', $hook, $callback, $priority];

        return true;
    }

    function remove_filter(string $hook, callable|string $callback, int $priority = 10): bool
    {
        Wp::$calls[] = ['remove_filter', $hook, $callback, $priority];

        return true;
    }

    function did_action(string $hook): int
    {
        return Wp::$did[$hook] ?? 0;
    }

    function __return_false(): bool
    {
        return false;
    }

    function __return_empty_string(): string
    {
        return '';
    }

    /**
     * @return array<never>
     */
    function __return_empty_array(): array
    {
        return [];
    }

    function get_option(string $name, mixed $default = false): mixed
    {
        return array_key_exists($name, Wp::$options) ? Wp::$options[$name] : $default;
    }

    function update_option(string $name, mixed $value, ?bool $autoload = null): bool
    {
        Wp::$options[$name] = $value;
        Wp::$autoload[$name] = $autoload === true;

        return true;
    }

    function flush_rewrite_rules(bool $hard = true): void
    {
        Wp::$flushes++;
    }

    function home_url(string $path = ''): string
    {
        return Wp::$home.$path;
    }

    function get_current_blog_id(): int
    {
        return Wp::$blogId;
    }

    function get_post_type(int|WP_Post|null $post = null): string|false
    {
        if ($post instanceof WP_Post) {
            return $post->post_type;
        }

        return Wp::$posts[(int) $post] ?? false;
    }

    /**
     * @return array<string, string|object>
     */
    function get_post_types(array $args = [], string $output = 'names'): array
    {
        if ($output === 'objects') {
            $objects = [];

            foreach (Wp::$postTypes as $name) {
                $objects[$name] = (object) [
                    'name' => $name,
                    'cap' => (object) ['edit_posts' => $name === 'page' ? 'edit_pages' : 'edit_posts'],
                    'labels' => (object) ['name' => ucfirst($name).'s'],
                ];
            }

            return $objects;
        }

        return array_combine(Wp::$postTypes, Wp::$postTypes);
    }

    /**
     * @return array<string, string>
     */
    function get_taxonomies(array $args = []): array
    {
        return array_combine(Wp::$taxonomies, Wp::$taxonomies);
    }

    function get_user_option(string $option): mixed
    {
        return Wp::$userOptions[$option] ?? false;
    }

    function remove_post_type_support(string $type, string $feature): void
    {
        Wp::$removedSupport[] = [$type, $feature];
    }

    function remove_menu_page(string $slug): false
    {
        Wp::$removed[] = 'menu:'.$slug;

        return false;
    }

    function remove_submenu_page(string $parent, string $slug): false
    {
        Wp::$removed[] = 'submenu:'.$parent.':'.$slug;

        return false;
    }

    function remove_meta_box(string $id, string $screen, string $context): void
    {
        Wp::$removed[] = 'meta_box:'.$id.':'.$screen.':'.$context;
    }

    function unregister_widget(string $widget): void
    {
        Wp::$removed[] = 'widget:'.$widget;
    }

    function esc_html(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES);
    }

    function is_admin(): bool
    {
        return Wp::$admin;
    }

    function is_search(): bool
    {
        return Wp::$search;
    }

    function get_search_link(): string
    {
        return Wp::$home.'/search/terms/';
    }

    function wp_safe_redirect(string $location, int $status = 302, string $by = 'WordPress'): bool
    {
        Wp::$redirect = $status.' '.$location.' '.$by;

        return false;
    }

    function status_header(int $code): void
    {
        Wp::$status = $code;
    }

    function nocache_headers(): void
    {
        Wp::$noCache = true;
    }

    function admin_url(string $path = ''): string
    {
        return 'https://example.test/wp-admin/'.$path;
    }

    function current_user_can(string $capability): bool
    {
        return Wp::$caps === null || in_array($capability, Wp::$caps, true);
    }

    function wp_add_dashboard_widget(string $id, string $title, callable $callback, mixed $control = null, mixed $args = null, string $context = 'normal', string $priority = 'core'): void
    {
        Wp::$widgets[] = [$id, $title, $callback, $context, $priority];
    }

    function get_bloginfo(string $show = ''): string
    {
        return Wp::$version;
    }

    function wp_count_posts(string $type): object
    {
        return (object) (Wp::$counts[$type] ?? []);
    }

    /**
     * @return array<int, object>
     */
    function get_core_updates(): array
    {
        return Wp::$coreUpdates;
    }

    /**
     * @return array<string, object>
     */
    function get_plugin_updates(): array
    {
        return Wp::$pluginUpdates;
    }

    /**
     * @return array<string, object>
     */
    function get_theme_updates(): array
    {
        return Wp::$themeUpdates;
    }

    function get_site_transient(string $name): mixed
    {
        return Wp::$themeOffers;
    }

    function get_current_screen(): ?object
    {
        return Wp::$screen;
    }

    function wp_convert_hr_to_bytes(string $value): int
    {
        return (int) $value * 1024 * 1024;
    }

    function config(string $key): mixed
    {
        if (Wp::$configThrows) {
            throw new RuntimeException('No application.');
        }

        return $key === 'pollora.comb' ? Wp::$config : null;
    }

    class WP_Post
    {
        public function __construct(public int $ID = 1, public string $post_type = 'post') {}
    }

    class WP_Admin_Bar
    {
        /** @var list<string> */
        public array $removed = [];

        /** @var array<string, mixed> */
        public array $node = [];

        public function remove_node(string $id): void
        {
            $this->removed[] = $id;
        }

        /** @param array<string, mixed> $node */
        public function add_node(array $node): void
        {
            $this->node = $node;
        }
    }

    class WP_Query
    {
        public bool $is_404 = false;

        public function __construct(public bool $embed = false) {}

        public function is_embed(): bool
        {
            return $this->embed;
        }

        public function set_404(): void
        {
            $this->embed = false;
            $this->is_404 = true;
        }
    }

    class WP_Rewrite
    {
        public function __construct(public string $search_base = 'search', public string $permastruct = 'search/%search%') {}

        public function get_search_permastruct(): string
        {
            return $this->permastruct;
        }
    }

    class WP_CLI
    {
        /** @var list<string> */
        public static array $out = [];

        /** @var array<string, mixed> */
        public static array $commands = [];

        public static function reset(): void
        {
            self::$out = [];
            self::$commands = [];
        }

        public static function add_command(string $name, mixed $callable): bool
        {
            self::$commands[$name] = $callable;

            return true;
        }

        public static function warning(string $message): void
        {
            self::$out[] = 'warning: '.$message;
        }

        public static function error(string $message): void
        {
            self::$out[] = 'error: '.$message;
        }
    }
}

namespace WP_CLI\Utils {
    use WP_CLI;

    /**
     * @param  array<mixed>  $items
     * @param  list<string>  $fields
     */
    function format_items(string $format, array $items, array $fields): void
    {
        foreach ($items as $item) {
            WP_CLI::$out[] = implode(' | ', is_array($item) ? array_map(strval(...), $item) : []);
        }
    }
}
