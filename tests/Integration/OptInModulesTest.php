<?php

declare(strict_types=1);

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\AdminMenuRegrouping;
use Pollora\Comb\Infrastructure\WordPress\Modules\AdminModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\CommentsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\EmbedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\FeedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ListsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\MenuModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\NoticesModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\PingsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ScreenModule;

require_once __DIR__.'/helpers.php';

/*
 * The opt-in modules on a real WordPress. Each test registers one, then takes its hooks off again.
 */

function removableHooks(): HookRegistrar
{
    return new class implements HookRegistrar
    {
        /** @var list<array{0: string, 1: string, 2: callable|string, 3: int}> */
        public array $undo = [];

        public function addAction(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
        {
            add_action($hook, $callback, $priority, $acceptedArgs);
            $this->undo[] = ['remove_action', $hook, $callback, $priority];
        }

        public function addFilter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
        {
            add_filter($hook, $callback, $priority, $acceptedArgs);
            $this->undo[] = ['remove_filter', $hook, $callback, $priority];
        }

        public function removeAction(string $hook, callable|string $callback, int $priority = 10): void
        {
            if (remove_action($hook, $callback, $priority)) {
                $this->undo[] = ['add_action', $hook, $callback, $priority];
            }
        }

        public function removeFilter(string $hook, callable|string $callback, int $priority = 10): void
        {
            if (remove_filter($hook, $callback, $priority)) {
                $this->undo[] = ['add_filter', $hook, $callback, $priority];
            }
        }

        public function restore(): void
        {
            foreach (array_reverse($this->undo) as [$function, $hook, $callback, $priority]) {
                $function($hook, $callback, $priority, 99);
            }
        }
    };
}

function enable(Module $module): HookRegistrar
{
    $hooks = removableHooks();
    $module->register($hooks, ModuleSettings::defaults($module->key())->switched(true));

    return $hooks;
}

afterEach(function (): void {
    if (isset($this->hooks) && is_object($this->hooks) && method_exists($this->hooks, 'restore')) {
        $this->hooks->restore();
    }
});

it('removed every feed template, so that WordPress answers a 404', function (): void {
    $this->hooks = enable(new FeedsModule);

    foreach (['rdf', 'rss', 'rss2', 'atom'] as $format) {
        expect(has_action('do_feed_'.$format))->toBeFalse();
    }

    expect(has_action('wp_head', 'feed_links'))->toBeFalse();
});

it('stops the site from being embedded, and keeps the proxy route', function (): void {
    $this->hooks = enable(new EmbedsModule);
    $post = wp_insert_post(['post_title' => 'Embed me', 'post_status' => 'publish']);

    expect(is_post_embeddable($post))->toBeFalse()
        ->and(has_action('wp_head', 'wp_oembed_add_discovery_links'))->toBeFalse()
        ->and(rest_get_server()->get_routes())->toHaveKey('/oembed/1.0/proxy');

    wp_delete_post($post, true);
});

it('answers an embed page with a 404 that no canonical redirect turns into the post', function (): void {
    $structure = (string) get_option('permalink_structure');
    usePermalinks('/%postname%/');
    $post = wp_insert_post(['post_title' => 'Embed me', 'post_name' => 'embed-me', 'post_status' => 'publish']);
    $wp = $GLOBALS['wp'];
    assert($wp instanceof WP);
    $url = home_url('/embed-me/embed/');

    try {
        // Control: without the module, the embed page answers.
        $wp->main(['name' => 'embed-me', 'embed' => 'true']);
        expect(is_embed())->toBeTrue();

        $this->hooks = enable(new EmbedsModule);
        $wp->main(['name' => 'embed-me', 'embed' => 'true']);

        expect(is_404())->toBeTrue()
            ->and(redirect_canonical($url, false))->toBeNull();

        // Control: WordPress itself would send the 404 to the post.
        remove_filter('redirect_canonical', '__return_false');
        expect(redirect_canonical($url, false))->toBe(get_permalink($post));
    } finally {
        wp_delete_post($post, true);
        usePermalinks($structure);
    }
});

it('closes pings, drops the trackback rules and keeps XML-RPC methods', function (): void {
    $structure = (string) get_option('permalink_structure');
    $post = wp_insert_post(['post_title' => 'Ping', 'post_status' => 'publish', 'ping_status' => 'open']);

    try {
        usePermalinks('/%postname%/');
        $before = trackbackRules();
        $openBefore = pings_open($post);

        $this->hooks = enable(new PingsModule);
        usePermalinks('/%postname%/');

        expect($before)->not()->toBe([])
            ->and($openBefore)->toBeTrue()
            ->and(trackbackRules())->toBe([])
            ->and(pings_open($post))->toBeFalse()
            ->and(has_action('do_all_pings', 'do_all_pingbacks'))->toBeFalse()
            ->and(apply_filters('xmlrpc_methods', ['pingback.ping' => 'this:pingback_ping', 'demo.sayHello' => 'this:sayHello']))->toHaveKey('demo.sayHello');
    } finally {
        $this->hooks->restore();
        $this->hooks = null;
        usePermalinks($structure);
        wp_delete_post($post, true);
    }
});

/**
 * The stored rules that lead to a trackback.
 *
 * @return array<mixed>
 */
function trackbackRules(): array
{
    $rules = get_option('rewrite_rules');

    return is_array($rules) ? array_filter($rules, static fn (mixed $query): bool => is_string($query) && str_contains($query, 'tb=1')) : [];
}

it('closes comments except on the content types it keeps', function (): void {
    $this->hooks = enable(new CommentsModule);
    post_type_exists('product') || register_post_type('product', ['public' => true, 'supports' => ['title', 'comments']]);
    $post = wp_insert_post(['post_title' => 'Closed', 'post_status' => 'publish', 'comment_status' => 'open']);
    $product = wp_insert_post(['post_title' => 'Open', 'post_type' => 'product', 'post_status' => 'publish', 'comment_status' => 'open']);

    expect(comments_open($post))->toBeFalse()
        ->and(comments_open($product))->toBeTrue()
        ->and(rest_get_server()->get_routes())->toHaveKey('/wp/v2/comments');

    wp_delete_post($post, true);
    wp_delete_post($product, true);
});

it('empties the footer of the administration and the Post via email settings, and lists no asset to prefetch', function (): void {
    $assets = [['href' => 'https://example.test/wp-admin/load-scripts.php', 'as' => 'script']];

    // The controls: without the module, WordPress keeps all three.
    expect(apply_filters('admin_footer_text', 'Thank you'))->toBe('Thank you')
        ->and(apply_filters('update_footer', 'Version'))->toBe('Version')
        ->and(apply_filters('wp_prefetch_admin_assets', $assets, '/wp-admin/'))->toBe($assets)
        ->and(apply_filters('enable_post_by_email_configuration', true))->toBeTrue();

    $this->hooks = enable(new AdminModule);

    expect(apply_filters('admin_footer_text', 'Thank you'))->toBe('')
        ->and(apply_filters('update_footer', 'Version'))->toBe('')
        ->and(apply_filters('wp_prefetch_admin_assets', $assets, '/wp-admin/'))->toBe([])
        ->and(apply_filters('enable_post_by_email_configuration', true))->toBeFalse();
});

it('takes the Events and News widget and the welcome panel off the dashboard', function (): void {
    require_once ABSPATH.'wp-admin/includes/class-wp-screen.php';
    require_once ABSPATH.'wp-admin/includes/screen.php';
    require_once ABSPATH.'wp-admin/includes/template.php';

    $GLOBALS['wp_meta_boxes']['dashboard']['side']['core']['dashboard_primary'] = ['id' => 'dashboard_primary'];
    add_action('welcome_panel', 'wp_welcome_panel');

    expect(has_action('welcome_panel', 'wp_welcome_panel'))->toBe(10);

    AdminModule::removeDashboardWidgets();
    AdminModule::removeWelcomePanel();

    expect($GLOBALS['wp_meta_boxes']['dashboard']['side']['core']['dashboard_primary'])->toBeFalse()
        ->and(has_action('welcome_panel', 'wp_welcome_panel'))->toBeFalse();
});

it('hides the admin bar on the site and keeps it in the administration, when asked to', function (): void {
    $settings = new ModuleSettings(ModuleKey::Admin, true, ['dashboard' => false, 'footer' => false, 'prefetch' => false, 'post_by_email' => false, 'wp_logo' => false, 'available_tools' => false, 'admin_bar' => true]);
    $module = new AdminModule;

    // Whatever else filters the admin bar (a plugin, a test double) would answer before the module: set it aside.
    $others = $GLOBALS['wp_filter']['show_admin_bar'] ?? null;
    unset($GLOBALS['wp_filter']['show_admin_bar']);

    $this->hooks = removableHooks();
    $module->register($this->hooks, $settings);

    // is_admin() reads the current screen, then WP_ADMIN: with neither, the request is on the site.
    $screen = $GLOBALS['current_screen'] ?? null;
    unset($GLOBALS['current_screen']);
    $onTheSite = apply_filters('show_admin_bar', true);
    $GLOBALS['current_screen'] = new class
    {
        public function in_admin(): bool
        {
            return true;
        }
    };
    $inTheAdmin = apply_filters('show_admin_bar', true);
    unset($GLOBALS['current_screen']);

    if ($screen !== null) {
        $GLOBALS['current_screen'] = $screen;
    }

    $this->hooks->restore();
    unset($GLOBALS['wp_filter']['show_admin_bar']);

    if ($others !== null) {
        $GLOBALS['wp_filter']['show_admin_bar'] = $others;
    }

    expect($onTheSite)->toBeFalse()
        ->and($inTheAdmin)->toBeTrue();
});

it('takes the WordPress menu off the admin bar', function (): void {
    // WordPress loads the class when it builds the bar of a request, which a CLI run never does.
    class_exists('WP_Admin_Bar') || require_once ABSPATH.WPINC.'/class-wp-admin-bar.php';

    $bar = new WP_Admin_Bar;
    $bar->add_node(['id' => 'wp-logo', 'title' => 'WordPress']);
    $bar->add_node(['id' => 'about', 'parent' => 'wp-logo', 'title' => 'About']);
    $bar->add_node(['id' => 'site-name', 'title' => 'Site']);

    expect($bar->get_node('wp-logo'))->not()->toBeNull();

    AdminModule::removeWpLogo($bar);

    expect($bar->get_node('wp-logo'))->toBeNull()
        ->and($bar->get_node('site-name'))->not()->toBeNull();
});

it('takes Available Tools off the Tools menu and keeps the other entries', function (): void {
    require_once ABSPATH.'wp-admin/includes/plugin.php';

    $submenu = $GLOBALS['submenu'] ?? null;
    $GLOBALS['submenu'] = [
        'tools.php' => [
            5 => ['Available Tools', 'edit_posts', 'tools.php'],
            10 => ['Import', 'import', 'import.php'],
            15 => ['Export', 'export', 'export.php'],
        ],
    ];

    AdminModule::removeAvailableTools();
    $left = array_column($GLOBALS['submenu']['tools.php'], 2);

    if ($submenu === null) {
        unset($GLOBALS['submenu']);
    } else {
        $GLOBALS['submenu'] = $submenu;
    }

    expect(array_values($left))->toBe(['import.php', 'export.php']);
});

/**
 * Runs a test against a side menu of its own, then puts the globals of WordPress back.
 *
 * @param  callable(): void  $test
 */
function withSideMenu(callable $test): void
{
    require_once ABSPATH.'wp-admin/includes/plugin.php';

    $names = ['menu', 'submenu', 'self', 'plugin_page', 'typenow', 'parent_file', 'submenu_file'];
    $saved = array_map(static fn (string $name): mixed => $GLOBALS[$name] ?? null, array_combine($names, $names));

    $GLOBALS['menu'] = [
        5 => ['Posts', 'read', 'edit.php', '', 'menu-top', 'menu-posts', 'dashicons-admin-post'],
        10 => ['Media', 'read', 'upload.php', '', 'menu-top', 'menu-media', 'dashicons-admin-media'],
    ];
    $GLOBALS['submenu'] = [
        'edit.php' => [5 => ['All Posts', 'read', 'edit.php'], 10 => ['Add New', 'read', 'post-new.php']],
    ];
    $GLOBALS['typenow'] = '';
    unset($GLOBALS['plugin_page'], $GLOBALS['submenu_file']);

    // WordPress registers a page and its hook only for a user who may see it.
    $user = get_current_user_id();
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    wp_set_current_user((int) ($admins[0] ?? 1));

    add_menu_page('Comb shop', 'Comb shop', 'read', 'comb-shop', static fn () => null);
    add_submenu_page('comb-shop', 'Comb settings', 'Comb settings', 'read', 'comb-shop-settings', static fn () => null);

    try {
        $test();
    } finally {
        wp_set_current_user($user);

        foreach ($saved as $name => $value) {
            if ($value === null) {
                unset($GLOBALS[$name]);
            } else {
                $GLOBALS[$name] = $value;
            }
        }
    }
}

it('gathers the side menu, keeps the address of a plugin page and marks the current row', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['self'] = 'edit.php';
        $regrouping = new AdminMenuRegrouping(static fn (): array => ['Site' => ['edit.php', 'comb-shop', 'upload.php']]);

        // The control: a plugin page under a parent that does not exist would be printed with its bare slug.
        expect(get_plugin_page_hook('comb-shop-settings', 'comb-site'))->toBeNull();

        expect($regrouping->parentFile('edit.php'))->toBe('comb-group-site')
            ->and(array_column($GLOBALS['menu'], 2))->toBe(['comb-group-site'])
            ->and(array_column($GLOBALS['submenu']['comb-group-site'], 2))->toBe(['edit.php', 'post-new.php', 'admin.php?page=comb-shop', 'admin.php?page=comb-shop-settings', 'upload.php'])
            ->and($regrouping->submenuFile(null))->toBe('edit.php');

        $GLOBALS['parent_file'] = 'comb-group-site';
        $regrouping->restoreParentFile();

        expect($GLOBALS['parent_file'])->toBe('edit.php');
    });
});

it('marks the plugin page being shown as the current row of its group', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['self'] = 'admin.php';
        $GLOBALS['plugin_page'] = 'comb-shop-settings';
        $regrouping = new AdminMenuRegrouping(static fn (): array => ['Site' => ['edit.php', 'comb-shop']]);

        expect($regrouping->parentFile('comb-shop'))->toBe('comb-group-site')
            ->and($regrouping->submenuFile(null))->toBe('admin.php?page=comb-shop-settings')
            ->and($regrouping->submenuFile('comb-shop'))->toBe('admin.php?page=comb-shop');
    });
});

it('leaves the parent alone for a screen outside the groups', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['self'] = 'upload.php';
        $regrouping = new AdminMenuRegrouping(static fn (): array => ['Site' => ['edit.php', 'comb-shop']]);

        expect($regrouping->parentFile('upload.php'))->toBe('upload.php')
            ->and($regrouping->submenuFile('upload.php'))->toBe('upload.php')
            ->and(array_column($GLOBALS['menu'], 2))->toBe(['comb-group-site', 'upload.php']);
    });
});

it('gathers the post types by default, leaves the media apart, and names the entry in the language of the user', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['menu'][15] = ['Pages', 'read', 'edit.php?post_type=page', '', 'menu-top', 'menu-pages', 'dashicons-admin-page'];
        $GLOBALS['submenu']['edit.php?post_type=page'] = [5 => ['All Pages', 'read', 'edit.php?post_type=page']];
        $GLOBALS['self'] = 'upload.php';
        $GLOBALS['typenow'] = '';
        $setLocale = static fn (): string => 'fr_FR';
        add_filter('locale', $setLocale);
        add_filter('determine_locale', $setLocale);

        $hooks = removableHooks();
        (new MenuModule)->register($hooks, ModuleSettings::defaults(ModuleKey::Menu)->switched(true));

        try {
            expect(apply_filters('parent_file', 'upload.php'))->toBe('upload.php')
                ->and(array_column($GLOBALS['menu'], 2))->toBe(['comb-group-contenus', 'upload.php', 'comb-shop'])
                ->and($GLOBALS['menu'][5][0])->toBe('Contenus')
                ->and(array_column($GLOBALS['submenu']['comb-group-contenus'], 2))->toContain('edit.php', 'edit.php?post_type=page');
        } finally {
            $hooks->restore();
            remove_filter('locale', $setLocale);
            remove_filter('determine_locale', $setLocale);
        }
    });
});

/**
 * Fires `admin_menu` with only the callbacks added by the test, not the ones of WordPress, which work on a real menu.
 *
 * @param  callable(): mixed  $fire
 */
function onlyMenuCallbacks(callable $fire): void
{
    $saved = $GLOBALS['wp_filter']['admin_menu'] ?? null;
    $own = new WP_Hook;

    foreach ($saved instanceof WP_Hook ? $saved->callbacks : [] as $priority => $callbacks) {
        if ($priority >= PHP_INT_MAX - 1) {
            foreach ($callbacks as $callback) {
                $own->add_filter('admin_menu', $callback['function'], $priority, $callback['accepted_args']);
            }
        }
    }

    $GLOBALS['wp_filter']['admin_menu'] = $own;

    try {
        $fire();
    } finally {
        if ($saved === null) {
            unset($GLOBALS['wp_filter']['admin_menu']);
        } else {
            $GLOBALS['wp_filter']['admin_menu'] = $saved;
        }
    }
}

it('hides entries and screens on admin_menu, before the regrouping, and gathers what is left', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['menu'][15] = ['Pages', 'read', 'edit.php?post_type=page', '', 'menu-top', 'menu-pages', 'dashicons-admin-page'];
        $GLOBALS['submenu']['edit.php?post_type=page'] = [5 => ['All Pages', 'read', 'edit.php?post_type=page']];
        $GLOBALS['self'] = 'edit.php';

        $hooks = removableHooks();
        $settings = ModuleSettings::defaults(ModuleKey::Menu)->switched(true)->with('hide', ['upload.php', 'edit.php>post-new.php']);
        (new MenuModule)->register($hooks, $settings);

        try {
            onlyMenuCallbacks(static fn () => do_action('admin_menu', ''));
            apply_filters('parent_file', 'edit.php');

            expect(array_column($GLOBALS['menu'], 2))->not()->toContain('upload.php')
                ->and(array_column($GLOBALS['submenu']['comb-group-content'], 2))->not()->toContain('upload.php', 'post-new.php')
                ->and(array_column($GLOBALS['submenu']['comb-group-content'], 2))->toContain('edit.php', 'edit.php?post_type=page');
        } finally {
            $hooks->restore();
        }
    });
});

it('orders the top-level entries with the menu_order filter, with the regrouping off', function (): void {
    $hooks = removableHooks();
    $settings = new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'order' => ['upload.php', 'edit.php']]);
    (new MenuModule)->register($hooks, $settings);

    try {
        expect(apply_filters('custom_menu_order', false))->toBeTrue()
            ->and(apply_filters('menu_order', ['index.php', 'separator1', 'edit.php', 'upload.php', 'plugins.php']))->toBe(['upload.php', 'edit.php', 'index.php', 'separator1', 'plugins.php']);
    } finally {
        $hooks->restore();
    }
});

it('renames an entry in the language of the user and keeps the counter, with the regrouping off', function (): void {
    withSideMenu(function (): void {
        $GLOBALS['menu'][25] = ['Comments <span class="awaiting-mod">2</span>', 'read', 'edit-comments.php', '', 'menu-top', 'menu-comments', 'dashicons-admin-comments'];
        $GLOBALS['submenu']['edit.php'][10] = ['Add New', 'read', 'post-new.php'];
        $setLocale = static fn (): string => 'fr_FR';
        add_filter('determine_locale', $setLocale);

        $hooks = removableHooks();
        $settings = new ModuleSettings(ModuleKey::Menu, true, [
            'content' => false,
            'rename' => ['edit-comments.php' => 'Feedback', 'edit.php>post-new.php' => 'Write'],
            'labels' => ['Feedback' => ['fr' => 'Retours']],
        ]);
        (new MenuModule)->register($hooks, $settings);

        try {
            onlyMenuCallbacks(static fn () => do_action('admin_menu', ''));

            expect($GLOBALS['menu'][25][0])->toBe('Retours <span class="awaiting-mod">2</span>')
                ->and($GLOBALS['submenu']['edit.php'][10][0])->toBe('Write')
                ->and($GLOBALS['menu'][5][0])->toBe('Posts');
        } finally {
            $hooks->restore();
            remove_filter('determine_locale', $setLocale);
        }
    });
});

it('prints the notices script and styles in the administration, in the language of the user, and not on the site', function (): void {
    // WordPress reads SERVER_NAME when it prints the scripts; the command line has none.
    $_SERVER['SERVER_NAME'] ??= 'example.org';
    $setLocale = static fn (): string => 'fr_FR';
    add_filter('determine_locale', $setLocale);

    $hooks = removableHooks();
    (new NoticesModule)->register($hooks, ModuleSettings::defaults(ModuleKey::Notices)->switched(true));

    try {
        ob_start();
        do_action('wp_head');
        do_action('wp_footer');
        $site = (string) ob_get_clean();

        expect($site)->not()->toContain('comb-notices');

        ob_start();
        do_action('admin_print_footer_scripts');
        do_action('admin_print_styles');
        $output = (string) ob_get_clean();

        expect($output)->toContain('comb-notices-script', '"title":"Notifications","threshold":1,"empty":"Aucune notification"', '<style id="comb-notices">');
    } finally {
        $hooks->restore();
        remove_filter('determine_locale', $setLocale);
    }
});

it('prints the lists style in the administration, and only there', function (): void {
    $this->hooks = enable(new ListsModule);

    ob_start();
    do_action('admin_print_styles');
    $css = (string) ob_get_clean();

    expect($css)->toContain('<style id="comb-lists">', 'position:sticky');
    expect($css)->not()->toContain('.row-actions{position:static');

    ob_start();
    do_action('wp_print_styles');
    expect((string) ob_get_clean())->not()->toContain('comb-lists');
});

it('gives a user without a preference the default number of items per page, and keeps the one a user saved', function (): void {
    $this->hooks = removableHooks();
    // Only the hooks of the module run on admin_init: the plugins active in this suite expect an administration request.
    $adminInit = $GLOBALS['wp_filter']['admin_init'] ?? null;
    $GLOBALS['wp_filter']['admin_init'] = new WP_Hook;
    (new ScreenModule)->register($this->hooks, ModuleSettings::defaults(ModuleKey::Screen)->switched(true));
    do_action('admin_init');
    $GLOBALS['wp_filter']['admin_init'] = $adminInit;

    $user = wp_insert_user(['user_login' => 'comb-'.wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'administrator']);
    wp_set_current_user($user);

    // WordPress's own default is 20, and its own lookup of the user option is what the module has to respect.
    expect(apply_filters('edit_post_per_page', 20))->toBe(50)
        ->and(apply_filters('edit_page_per_page', 20))->toBe(50)
        ->and(apply_filters('edit_category_per_page', 20))->toBe(50)
        ->and(apply_filters('users_per_page', 20))->toBe(50)
        ->and(apply_filters('upload_per_page', 20))->toBe(50);

    update_user_option($user, 'edit_post_per_page', 10);

    expect(apply_filters('edit_post_per_page', 10))->toBe(10)
        ->and(apply_filters('edit_page_per_page', 20))->toBe(50);
});

it('hides the columns and the meta boxes by default, until the user saves a choice', function (): void {
    $this->hooks = removableHooks();
    (new ScreenModule)->register($this->hooks, new ModuleSettings(ModuleKey::Screen, true, ['per_page' => 0, 'hidden_columns' => ['author', 'tags'], 'hidden_meta_boxes' => ['postcustom']]));

    $user = wp_insert_user(['user_login' => 'comb-'.wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'administrator']);
    wp_set_current_user($user);
    $screen = WP_Screen::get('edit-post');

    expect(get_hidden_columns($screen))->toContain('author', 'tags');

    $screen = WP_Screen::get('post');

    expect(get_hidden_meta_boxes($screen))->toContain('postcustom');

    update_user_option($user, 'manageedit-postcolumnshidden', ['comments']);
    update_user_option($user, 'metaboxhidden_post', ['slugdiv']);

    expect(get_hidden_columns(WP_Screen::get('edit-post')))->toBe(['comments'])
        ->and(get_hidden_meta_boxes(WP_Screen::get('post')))->toBe(['slugdiv']);
});
