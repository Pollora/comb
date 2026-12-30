<?php

declare(strict_types=1);

namespace Pollora\Comb\Tests\Support;

/**
 * The state behind the doubles of WordPress in tests/Support/wordpress.php, reset before every unit test.
 */
final class Wp
{
    /** @var list<array{0: string, 1: string, 2: mixed, 3: int, 4?: int}> what was added and removed, in order */
    public static array $calls = [];

    /** @var array<string, int> */
    public static array $did = [];

    /** @var array<string, mixed> */
    public static array $options = [];

    /** @var array<string, bool> the autoload flag each option was last saved with */
    public static array $autoload = [];

    public static int $flushes = 0;

    public static string $home = 'https://example.test';

    /** @var array<int, string> post ID => post type */
    public static array $posts = [];

    /** @var list<string> */
    public static array $postTypes = ['post', 'page'];

    /** @var list<string> */
    public static array $taxonomies = ['category', 'post_tag'];

    /** @var array<string, mixed> the options the current user saved */
    public static array $userOptions = [];

    /** @var list<array{0: string, 1: string}> */
    public static array $removedSupport = [];

    /** @var list<string> */
    public static array $removed = [];

    public static mixed $config = null;

    public static bool $configThrows = false;

    public static bool $admin = false;

    public static bool $search = false;

    public static ?string $redirect = null;

    public static ?int $status = null;

    public static bool $noCache = false;

    public static int $blogId = 1;

    /** @var list<string>|null the capabilities the current user holds; null means all of them */
    public static ?array $caps = null;

    /** @var list<array{0: string, 1: string, 2: mixed}> the dashboard widgets added: id, title, callback */
    public static array $widgets = [];

    public static string $version = '7.2';

    /** @var list<object> */
    public static array $coreUpdates = [];

    /** @var array<string, object> */
    public static array $pluginUpdates = [];

    /** @var array<string, object> */
    public static array $themeUpdates = [];

    public static mixed $themeOffers = null;

    public static ?object $screen = null;

    /** @var array<string, array<string, int>> post type => status => count */
    public static array $counts = [];

    public static function reset(): void
    {
        self::$calls = [];
        self::$did = [];
        self::$options = [];
        self::$autoload = [];
        self::$flushes = 0;
        self::$home = 'https://example.test';
        self::$posts = [];
        self::$postTypes = ['post', 'page'];
        self::$taxonomies = ['category', 'post_tag'];
        self::$userOptions = [];
        self::$removedSupport = [];
        self::$removed = [];
        self::$config = null;
        self::$configThrows = false;
        self::$admin = false;
        self::$search = false;
        self::$redirect = null;
        self::$status = null;
        self::$noCache = false;
        self::$blogId = 1;
        self::$caps = null;
        self::$widgets = [];
        self::$version = '7.2';
        self::$coreUpdates = [];
        self::$pluginUpdates = [];
        self::$themeUpdates = [];
        self::$themeOffers = null;
        self::$screen = null;
        self::$counts = [];
        unset($_SERVER['REQUEST_URI']);
        $GLOBALS['wp_query'] = null;
        $GLOBALS['wp_rewrite'] = null;
        \WP_CLI::reset();
    }
}
