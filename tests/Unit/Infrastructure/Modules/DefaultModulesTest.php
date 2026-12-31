<?php

declare(strict_types=1);

use Pollora\Comb\Application\Module;
use Pollora\Comb\Domain\Dashboard\Meter;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\AdminMenuRegrouping;
use Pollora\Comb\Infrastructure\WordPress\DashboardWidgets;
use Pollora\Comb\Infrastructure\WordPress\DefaultModules;
use Pollora\Comb\Infrastructure\WordPress\Modules\AdminModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\CommentsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\DashboardModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\EmbedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\EmojiModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\FeedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\HeadLinksModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ListsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\MenuModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\NiceSearchModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\NoticesModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\PingsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\PolishModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\RandomContentModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\SchemeModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\ScreenModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\SelfPingsModule;
use Pollora\Comb\Infrastructure\WordPress\SidebarChrome;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Comb\Tests\Support\Wp;
use WP_Admin_Bar;

/*
 * What each module asks of the hook system. The priorities matter: a removal at another priority than the one core
 * used removes nothing. The integration suite checks the effect on a real WordPress.
 */

function registered(object $module, ?ModuleSettings $settings = null): RecordingHooks
{
    assert($module instanceof Module);
    $hooks = new RecordingHooks;
    $module->register($hooks, $settings ?? ModuleSettings::defaults($module->key())->switched(true));

    return $hooks;
}

it('implements one module per key, each once', function (): void {
    $keys = array_map(static fn (Module $module): ModuleKey => $module->key(), DefaultModules::all());

    expect($keys)->toBe(ModuleKey::cases());
});

it('supports the random content redirect only where WordPress has it', function (): void {
    expect((new RandomContentModule)->isSupported())->toBe(function_exists('wp_is_random_content_redirect_enabled'))
        ->and((new HeadLinksModule)->isSupported())->toBeTrue();
});

it('turns the random content redirect off, whoever else filters it', function (): void {
    $hooks = registered(new RandomContentModule);

    expect($hooks->added('wp_enable_random_content_redirect'))->toBe('__return_false')
        ->and($hooks->priority('wp_enable_random_content_redirect'))->toBe(PHP_INT_MAX);
});

it('removes the head links and headers, and leaves X-Pingback to Hornet', function (): void {
    $hooks = registered(new HeadLinksModule);

    expect($hooks->removals())->toBe([
        'wp_head wp_shortlink_wp_head 10',
        'template_redirect wp_shortlink_header 11',
        'wp_head rest_output_link_wp_head 10',
        'template_redirect rest_output_link_header 11',
        'wp_head feed_links_extra 3',
    ])
        ->and($hooks->added('feed_links_show_comments_feed'))->toBe('__return_false')
        ->and($hooks->added('x_redirect_by'))->toBe('__return_false')
        ->and($hooks->added('wp_headers'))->toBeNull()
        ->and($hooks->added('xmlrpc_methods'))->toBeNull();
});

it('removes the emoji script and styles from the site only, by default', function (): void {
    $hooks = registered(new EmojiModule);

    expect($hooks->removals())->toBe([
        'wp_head print_emoji_detection_script 7',
        'wp_enqueue_scripts wp_enqueue_emoji_styles 10',
        'wp_print_styles print_emoji_styles 10',
        'embed_head print_emoji_detection_script 10',
        'enqueue_embed_scripts wp_enqueue_emoji_styles 10',
    ])
        ->and($hooks->added('emoji_svg_url'))->toBe('__return_false')
        ->and($hooks->added('tiny_mce_plugins'))->toBeNull();
});

it('removes them from the administration on demand', function (): void {
    $hooks = registered(new EmojiModule, new ModuleSettings(ModuleKey::Emoji, true, ['front' => false, 'admin' => true]));

    expect($hooks->removals())->toBe([
        'admin_print_scripts print_emoji_detection_script 10',
        'admin_enqueue_scripts wp_enqueue_emoji_styles 10',
        'admin_print_styles print_emoji_styles 10',
    ]);

    $plugins = $hooks->added('tiny_mce_plugins');
    assert(is_callable($plugins));

    expect($plugins(['wplink', 'wpemoji', 'lists']))->toBe(['wplink', 'lists'])
        ->and($plugins('not a list'))->toBe('not a list');
});

it('drops the links to the site from the pings, by reference', function (): void {
    Wp::$home = 'https://example.test';
    $hooks = registered(new SelfPingsModule);
    $callback = $hooks->added('pre_ping');
    assert($callback instanceof Closure);

    $links = ['https://example.test/hello/', 'https://other.test/', 'https://example.test.evil.test/'];
    $callback($links);

    expect($links)->toBe(['https://other.test/', 'https://example.test.evil.test/']);
});

it('removes the feed templates and links', function (): void {
    $hooks = registered(new FeedsModule);

    expect($hooks->removals())->toBe([
        'do_feed_rdf do_feed_rdf 10',
        'do_feed_rss do_feed_rss 10',
        'do_feed_rss2 do_feed_rss2 10',
        'do_feed_atom do_feed_atom 10',
        'wp_head feed_links 2',
        'wp_head feed_links_extra 3',
    ])
        ->and($hooks->added('feed_links_show_posts_feed'))->toBe('__return_false')
        ->and($hooks->added('feed_links_show_comments_feed'))->toBe('__return_false');
});

it('stops the site from being embedded, and keeps the consumer side', function (): void {
    $hooks = registered(new EmbedsModule);

    expect($hooks->removals())->toBe([
        'wp_head wp_oembed_add_discovery_links 4',
        'wp_head wp_oembed_add_discovery_links 10',
        'wp_head wp_oembed_add_host_js 10',
        'embed_oembed_html wp_maybe_enqueue_oembed_host_js 10',
    ])
        ->and($hooks->added('is_post_embeddable'))->toBe('__return_false')
        ->and($hooks->removals())->not()->toContain('rest_api_init wp_oembed_register_route 10');
});

it('answers an embed page with a 404, and nothing else', function (): void {
    $GLOBALS['wp_query'] = new WP_Query(embed: false);
    EmbedsModule::notFound();

    expect(Wp::$status)->toBeNull()
        ->and(Wp::$calls)->toBe([]);

    $GLOBALS['wp_query'] = $query = new WP_Query(embed: true);
    EmbedsModule::notFound();

    expect($query->is_404)->toBeTrue()
        ->and(Wp::$status)->toBe(404)
        ->and(Wp::$noCache)->toBeTrue()
        ->and(Wp::$calls)->toBe([['add_filter', 'redirect_canonical', '__return_false', 10, 1]]);
});

it('turns pings off in every direction by default, without touching XML-RPC', function (): void {
    $hooks = registered(new PingsModule);

    expect($hooks->removals())->toBe([
        'do_all_pings do_all_pingbacks 10',
        'do_all_pings do_all_trackbacks 10',
        'do_all_pings generic_ping 10',
        'do_all_pings do_all_enclosures 10',
    ])
        ->and($hooks->added('pings_open'))->toBe('__return_false')
        ->and($hooks->added('xmlrpc_methods'))->toBeNull();

    $rules = $hooks->added('rewrite_rules_array');
    assert(is_callable($rules));

    expect($rules(['(.+)/trackback/?$' => 'index.php?name=$matches[1]&tb=1', '(.+)/?$' => 'index.php?name=$matches[1]', 'x' => 3]))
        ->toBe(['(.+)/?$' => 'index.php?name=$matches[1]', 'x' => 3])
        ->and($rules('not rules'))->toBe('not rules');
});

it('turns only the chosen pings off', function (): void {
    $hooks = registered(new PingsModule, new ModuleSettings(ModuleKey::Pings, true, ['outgoing' => false, 'incoming' => false, 'enclosures' => true]));

    expect($hooks->removals())->toBe(['do_all_pings do_all_enclosures 10'])
        ->and($hooks->added('pings_open'))->toBeNull();
});

it('closes comments except on the content types it keeps', function (): void {
    Wp::$posts = [1 => 'post', 2 => 'product'];
    $hooks = registered(new CommentsModule);
    $close = $hooks->added('comments_open');
    assert(is_callable($close));

    expect($close(true, 1))->toBeFalse()
        ->and($close(true, 2))->toBeTrue()
        ->and($close(false, 2))->toBeFalse()
        ->and($close(true, new WP_Post(3, 'product')))->toBeTrue()
        ->and($close(true, '2'))->toBeTrue()
        ->and($close(true, null))->toBeFalse()
        ->and($close(true, 99))->toBeFalse()
        ->and($hooks->priority('comments_open'))->toBe(PHP_INT_MAX)
        ->and($hooks->added('pings_open'))->toBe($close);
});

it('closes comments everywhere when nothing is kept', function (): void {
    Wp::$posts = [2 => 'product'];

    expect(CommentsModule::isKept(2, []))->toBeFalse();
});

it('takes comments out of the administration', function (): void {
    Wp::$postTypes = ['post', 'page', 'product'];
    $hooks = registered(new CommentsModule);

    foreach (['init', 'admin_menu', 'wp_dashboard_setup', 'widgets_init'] as $hook) {
        $callback = $hooks->added($hook);
        assert(is_callable($callback));
        $callback();
    }

    $bar = new WP_Admin_Bar;
    $node = $hooks->added('admin_bar_menu');
    assert(is_callable($node));
    $node($bar);
    $node('not a bar');

    expect(Wp::$removedSupport)->toBe([['post', 'comments'], ['post', 'trackbacks'], ['page', 'comments'], ['page', 'trackbacks']])
        ->and(Wp::$removed)->toBe(['menu:edit-comments.php', 'meta_box:dashboard_recent_comments:dashboard:normal', 'widget:WP_Widget_Recent_Comments'])
        ->and($bar->removed)->toBe(['comments']);
});

it('only closes, or only hides, on demand', function (): void {
    $closeOnly = registered(new CommentsModule, new ModuleSettings(ModuleKey::Comments, true, ['close' => true, 'hide_ui' => false, 'keep' => []]));
    $hideOnly = registered(new CommentsModule, new ModuleSettings(ModuleKey::Comments, true, ['close' => false, 'hide_ui' => true, 'keep' => []]));

    expect($closeOnly->added('admin_menu'))->toBeNull()
        ->and($hideOnly->added('comments_open'))->toBeNull();
});

it('moves a plain search to its pretty URL', function (): void {
    $hooks = registered(new NiceSearchModule);
    $GLOBALS['wp_rewrite'] = new WP_Rewrite;
    Wp::$search = true;
    $_SERVER['REQUEST_URI'] = '/?s=terms';

    expect($hooks->priority('template_redirect'))->toBe(1)
        ->and(NiceSearchModule::target())->toBe('https://example.test/search/terms/');

    NiceSearchModule::redirect();

    expect(Wp::$redirect)->toBe('301 https://example.test/search/terms/ Comb');
});

it('leaves the other requests where they are', function (string $uri, bool $search, bool $admin, ?WP_Rewrite $rewrite): void {
    $GLOBALS['wp_rewrite'] = $rewrite;
    Wp::$search = $search;
    Wp::$admin = $admin;
    $_SERVER['REQUEST_URI'] = $uri;

    NiceSearchModule::redirect();

    expect(NiceSearchModule::target())->toBeNull()
        ->and(Wp::$redirect)->toBeNull();
})->with([
    'not a search' => ['/?s=terms', false, false, new WP_Rewrite],
    'in the administration' => ['/?s=terms', true, true, new WP_Rewrite],
    'no rewrite rules' => ['/?s=terms', true, false, null],
    'plain permalinks' => ['/?s=terms', true, false, new WP_Rewrite('search', '')],
    'already pretty' => ['/search/terms/', true, false, new WP_Rewrite],
    'narrowed' => ['/?s=terms&post_type=product', true, false, new WP_Rewrite],
]);

it('reads a request URI that is not a string as none', function (): void {
    $GLOBALS['wp_rewrite'] = new WP_Rewrite;
    Wp::$search = true;
    $_SERVER['REQUEST_URI'] = ['not', 'a', 'string'];

    expect(NiceSearchModule::target())->toBeNull();
});

it('tells Yoast SEO the pretty search URL', function (): void {
    $GLOBALS['wp_rewrite'] = new WP_Rewrite('recherche');

    expect(NiceSearchModule::searchUrlTemplate())->toBe('https://example.test/recherche/{search_term_string}');

    $GLOBALS['wp_rewrite'] = null;

    expect(NiceSearchModule::searchUrlTemplate())->toBe('https://example.test/search/{search_term_string}');
});

it('lightens the administration, and leaves the admin bar for those who ask', function (): void {
    $hooks = registered(new AdminModule);

    expect($hooks->added('wp_dashboard_setup'))->not()->toBeNull()
        ->and($hooks->priority('wp_dashboard_setup'))->toBe(PHP_INT_MAX)
        ->and($hooks->priority('admin_init'))->toBe(PHP_INT_MAX)
        ->and($hooks->added('admin_footer_text'))->toBe('__return_empty_string')
        ->and($hooks->added('update_footer'))->toBe('__return_empty_string')
        ->and($hooks->added('wp_prefetch_admin_assets'))->toBe('__return_empty_array')
        ->and($hooks->added('enable_post_by_email_configuration'))->toBe('__return_false')
        ->and($hooks->priority('admin_bar_menu'))->toBe(PHP_INT_MAX)
        ->and($hooks->priority('admin_menu'))->toBe(PHP_INT_MAX)
        ->and($hooks->added('show_admin_bar'))->toBeNull()
        ->and($hooks->removals())->toBe([]);
});

it('takes the Events and News widget and the welcome panel off the dashboard', function (): void {
    AdminModule::removeDashboardWidgets();
    AdminModule::removeWelcomePanel();

    expect(Wp::$removed)->toBe(['meta_box:dashboard_primary:dashboard:side'])
        ->and(Wp::$calls)->toBe([['remove_action', 'welcome_panel', 'wp_welcome_panel', 10]]);
});

it('hides the admin bar on the site only, when asked to', function (): void {
    $hooks = registered(new AdminModule, new ModuleSettings(ModuleKey::Admin, true, ['dashboard' => false, 'footer' => false, 'prefetch' => false, 'post_by_email' => false, 'wp_logo' => false, 'available_tools' => false, 'admin_bar' => true]));
    $hide = $hooks->added('show_admin_bar');
    assert(is_callable($hide));

    Wp::$admin = false;
    $onTheSite = $hide(true);
    Wp::$admin = true;

    expect($onTheSite)->toBeFalse()
        ->and($hide(true))->toBeTrue()
        ->and($hide(false))->toBeFalse()
        ->and($hooks->priority('show_admin_bar'))->toBe(PHP_INT_MAX)
        ->and(count($hooks->calls))->toBe(1);
});

it('takes the WordPress menu off the admin bar', function (): void {
    $bar = new WP_Admin_Bar;
    AdminModule::removeWpLogo($bar);
    AdminModule::removeWpLogo('not a bar');

    expect($bar->removed)->toBe(['wp-logo']);
});

it('takes Available Tools off the Tools menu', function (): void {
    AdminModule::removeAvailableTools();

    expect(Wp::$removed)->toBe(['submenu:tools.php:tools.php']);
});

it('regroups the side menu unless there is nothing to gather', function (): void {
    $none = registered(new MenuModule, ModuleSettings::defaults(ModuleKey::Menu)->switched(true)->with('content', false)->with('site_header', false)->with('user_card', false));
    $content = registered(new MenuModule);
    $some = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'groups' => ['Content' => ['edit.php', 'upload.php']]]));

    expect($none->calls)->toBe([])
        ->and($content->priority('parent_file'))->toBe(PHP_INT_MAX)
        ->and($some->priority('parent_file'))->toBe(PHP_INT_MAX)
        ->and($some->priority('submenu_file'))->toBe(PHP_INT_MAX)
        ->and($some->priority('in_admin_header'))->toBe(0)
        ->and($some->added('admin_print_styles'))->not()->toBeNull();
});

it('registers the hooks of each menu option on its own, with the regrouping off', function (): void {
    $off = new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'groups' => [], 'hide' => ['tools.php'], 'order' => ['upload.php'], 'rename' => ['edit.php' => 'Articles']]);
    $hide = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'hide' => ['tools.php']]));
    $order = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'order' => ['upload.php']]));
    $rename = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'rename' => ['edit.php' => 'Articles']]));
    $all = registered(new MenuModule, $off);

    expect($hide->priority('admin_menu'))->toBe(PHP_INT_MAX - 1)
        ->and($hide->added('menu_order'))->toBeNull()
        ->and($hide->added('parent_file'))->toBeNull()
        ->and($order->priority('menu_order'))->toBe(PHP_INT_MAX)
        ->and($order->priority('custom_menu_order'))->toBe(PHP_INT_MAX)
        ->and($order->added('admin_menu'))->toBeNull()
        ->and($rename->priority('admin_menu'))->toBe(PHP_INT_MAX)
        ->and($rename->added('menu_order'))->toBeNull()
        ->and($all->added('parent_file'))->toBeNull();
});

it('hides entries and screens, and puts the first slugs of the menu where the filter lets it', function (): void {
    MenuModule::hide(['tools.php', 'options-general.php>options-discussion.php']);

    expect(Wp::$removed)->toBe(['menu:tools.php', 'submenu:options-general.php:options-discussion.php'])
        ->and(MenuModule::order(['index.php', 'separator1', 'edit.php', 'upload.php'], ['upload.php']))->toBe(['upload.php', 'index.php', 'separator1', 'edit.php'])
        ->and(MenuModule::order('not a list', ['upload.php']))->toBe('not a list');
});

it('prints styles that set no colour of their own', function (): void {
    ob_start();
    MenuModule::printStyles();
    $css = (string) ob_get_clean();

    expect($css)->toContain('var(--wp-admin-theme-color', 'color-mix(in srgb,currentColor')
        ->and($css)->not()->toMatch('/#[0-9a-f]{3,6}\b(?!\s*[;,)])|rgb\(|hsl\(/i');
});

it('draws the line between two groups of the menu in the colour of the link, on a pseudo-element', function (): void {
    ob_start();
    MenuModule::printStyles();
    $css = (string) ob_get_clean();

    expect($css)->toContain('a.comb-entry:not(.wp-first-item)::before{content:"";position:absolute', 'background:color-mix(in srgb,currentColor 18%,transparent)')
        ->and($css)->not()->toContain('border-top')
        ->and($css)->not()->toContain('li:has(');
});

it('prints the notices hub in the administration only, through admin hooks', function (): void {
    $hooks = registered(new NoticesModule);

    expect(array_column($hooks->calls, 1))->toBe(['admin_print_styles', 'admin_bar_menu', 'admin_print_footer_scripts'])
        ->and($hooks->priority('admin_print_styles'))->toBe(10);
});

it('prints a script with the title in the locale of the user and the threshold', function (): void {
    $hooks = registered(new NoticesModule, new ModuleSettings(ModuleKey::Notices, true, ['threshold' => 5, 'title' => 'Alerts', 'labels' => ['Alerts' => ['en' => 'Alerts', 'fr' => 'Alertes']]]));
    $print = $hooks->added('admin_print_footer_scripts');
    assert(is_callable($print));

    ob_start();
    $print();
    $js = (string) ob_get_clean();

    expect($js)->toStartWith('<script id="comb-notices-script">')
        ->and($js)->toContain('"title":"Alerts","threshold":5')
        ->and(NoticesModule::script('Alertes', 0))->toContain('"title":"Alertes","threshold":0')
        ->and(NoticesModule::script('</script><b>"x"', 2))->not()->toContain('</script>');
});

it('prints a hub script and styles that set no colour of their own', function (): void {
    ob_start();
    NoticesModule::printStyles();
    $css = (string) ob_get_clean();
    $js = NoticesModule::script('Notifications', 2);
    $colour = '/#[0-9a-f]{3,8}\b(?!\s*[;,)])|rgba?\(|hsla?\(|\b(red|blue|green|white|black|gray|grey|orange|yellow)\b/i';

    expect($css)->toContain('var(--wp-admin-theme-color', 'color-mix(in srgb,currentColor')
        ->and($css)->not()->toMatch($colour)
        ->and($js)->not()->toMatch($colour)
        ->and($js)->toContain('aria-expanded');
});

it('builds a bell in the admin bar and a drawer, and reads the notices of the wrap of the screen', function (): void {
    $js = NoticesModule::script('Notifications', 2);

    expect($js)->toContain('wp-admin-bar-', '__bell', "'aside'", "'Escape'", "'mousedown'")
        ->and($js)->toContain("matches('.wrap')", 'found.length>=c.threshold')
        ->and($js)->not()->toContain('comb-notices__toggle');
});

it('prints the bell in the admin bar itself, with its title escaped', function (): void {
    $bar = new WP_Admin_Bar;
    $hooks = registered(new NoticesModule, new ModuleSettings(ModuleKey::Notices, true, ['threshold' => 2, 'title' => 'A<b>', 'labels' => []]));
    $add = $hooks->added('admin_bar_menu');
    assert(is_callable($add));
    Wp::$admin = false;
    $add($bar);
    $onTheSite = $bar->node;
    Wp::$admin = true;
    $add($bar);
    Wp::$admin = false;

    expect($onTheSite)->toBe([])
        ->and($bar->node['parent'])->toBe('top-secondary')
        ->and($bar->node['title'])->toContain('dashicons-bell', 'aria-controls="comb-notices-drawer"', 'A&lt;b&gt;')
        ->and($bar->node['title'])->not()->toContain('<b>');
});

it('keeps the bell in the admin bar under 782px, where WordPress shows a short list of items only', function (): void {
    ob_start();
    NoticesModule::printStyles();
    $css = (string) ob_get_clean();

    expect($css)->toContain('@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-comb-notices-hub{display:block}')
        ->and($css)->toContain('@media screen and (min-width:783px){#wpadminbar #wp-admin-bar-comb-notices-hub .dashicons{')
        ->and($css)->not()->toContain('.dashicons{width:32px');
});

it('hides the notices until the script has moved them, and always lifts the guard', function (): void {
    ob_start();
    NoticesModule::printStyles();
    $head = (string) ob_get_clean();
    $js = NoticesModule::script('Notifications', 2);

    expect($head)->toContain('comb-notices-pending', 'setTimeout')
        ->and($head)->toContain('#wpbody-content>.wrap>:is(.notice')
        ->and($head)->not()->toContain('notice-error{display')
        ->and($js)->toContain("-pending'", "function run(){\nrelease();");
});

it('keeps errors, settings notices and the answers to an action where they are', function (): void {
    $js = NoticesModule::script('Notifications', 1);

    ob_start();
    NoticesModule::printStyles();
    $head = (string) ob_get_clean();

    expect($js)->toContain('.notice-error,.error,.settings-error', "fb&&n.matches('.updated,.notice-success')", "-action'")
        ->and($head)->toContain('comb-notices-action', 'settings-updated', 'trashed', 'location.search');
});

it('draws a severity icon in the colour of the own border of a notice, and counts what was not seen', function (): void {
    $js = NoticesModule::script('Notifications', 1);

    expect($js)->toContain("'dismiss'", "'warning'", "'yes-alt'", "'info'", 'borderInlineStartColor', '--comb-severity', 'localStorage', 'is-unseen')
        ->and($js)->toContain('MutationObserver', 'addedNodes', 'head.focus', 'aria-labelledby');
});

it('prints an empty state, a status for screen readers, and no background or border on the notices of the drawer', function (): void {
    ob_start();
    NoticesModule::printStyles();
    $css = (string) ob_get_clean();

    expect(NoticesModule::bell('N'))->toContain('role="status"', 'aria-live="polite"')
        ->and(NoticesModule::script('N', 1, 'Nothing'))->toContain('"empty":"Nothing"')
        ->and($css)->toContain('.comb-notices__empty', 'border:0!important;background:none!important;box-shadow:none!important', 'var(--comb-severity,currentColor)');
});

it('prints a script that is valid JavaScript', function (): void {
    $node = trim((string) shell_exec('command -v node 2>/dev/null'));

    if ($node === '') {
        $this->markTestSkipped('node is not installed');
    }

    $file = tempnam(sys_get_temp_dir(), 'comb-notices').'.js';
    file_put_contents($file, NoticesModule::script('Notifications', 2));
    exec(escapeshellarg($node).' --check '.escapeshellarg($file).' 2>&1', $output, $status);
    unlink($file);

    expect($status)->toBe(0, implode("\n", $output));
});

it('prints the lists styles in the administration only, and only when an option asks for one', function (): void {
    $on = registered(new ListsModule);
    $none = registered(new ListsModule, new ModuleSettings(ModuleKey::Lists, true, ['row_actions' => false, 'row_ids' => false, 'sticky_save' => false, 'sticky_header' => false, 'density' => 'comfortable']));

    expect($on->added('admin_print_styles'))->not()->toBeNull()
        ->and($on->calls)->toHaveCount(4)
        ->and($none->calls)->toBe([]);
});

it('asks for each lists rule through its own option', function (): void {
    $css = static fn (array $options): string => ListsModule::css(new ModuleSettings(ModuleKey::Lists, true, [...ModuleKey::Lists->defaultOptions(), ...$options]));
    $off = ['row_actions' => false, 'row_ids' => false, 'sticky_save' => false, 'sticky_header' => false];

    expect($css($off))->toBe('')
        ->and($css([...$off, 'row_actions' => true]))->toContain('.row-actions')->not()->toContain('sticky')
        ->and($css([...$off, 'sticky_save' => true]))->toContain('#wpbody-content>.wrap>form>p.submit', 'position:sticky;bottom:0', 'margin:20px -20px 0 -22px', 'var(--comb-surface,', 'var(--comb-line,', 'clip-path:inset(0 0 -100vh 0)', '#wpwrap:has(#wpbody-content>.wrap>form>p.submit) #wpfooter{position:static;padding-block:0}')->not()->toContain('.row-actions')
        ->and($css([...$off, 'sticky_save' => true]))->not()->toContain('#wpbody-content form>')
        ->and($css([...$off, 'sticky_header' => true]))->toContain('thead th', 'top:calc(var(--wp-admin--admin-bar--height,32px) + var(--comb-bar-extra,0px))', 'top:calc(46px + var(--comb-bar-extra,0px))', '.wp-list-table tfoot{display:none}', 'body.woocommerce-embed-page{--comb-bar-extra:32px}')->not()->toContain('tablenav')
        ->and($css([...$off, 'density' => 'compact']))->toContain('--comb-row-padding')
        ->and($css([...$off, 'density' => 'comfortable']))->toBe('');
});

it('prints lists styles that set no colour of their own', function (): void {
    ob_start();
    ListsModule::printStyles(ModuleSettings::defaults(ModuleKey::Lists)->switched(true));
    $css = (string) ob_get_clean();
    ob_start();
    ListsModule::printStyles(new ModuleSettings(ModuleKey::Lists, true, [...ModuleKey::Lists->defaultOptions(), 'density' => 'compact']));
    $compact = (string) ob_get_clean();

    expect($css)->toStartWith('<style id="comb-lists">')
        ->and($css)->toContain('color-mix(in srgb,currentColor')->not()->toContain('--comb-row-padding')
        ->and($compact)->toContain('--comb-row-padding:3px', 'var(--comb-row-padding)');

    foreach ([$css, $compact] as $block) {
        expect($block)->not()->toMatch('/#[0-9a-f]{3,6}\b(?!\s*[;,)])|rgb\(|rgba\(|hsl\(/i');
    }
});

it('hooks the screen defaults only for the options that are set', function (): void {
    $default = registered(new ScreenModule);
    $none = registered(new ScreenModule, new ModuleSettings(ModuleKey::Screen, true, ['per_page' => 0, 'hidden_columns' => [], 'hidden_meta_boxes' => []]));
    $all = registered(new ScreenModule, new ModuleSettings(ModuleKey::Screen, true, ['per_page' => 50, 'hidden_columns' => ['author'], 'hidden_meta_boxes' => ['postcustom']]));

    expect($default->added('admin_init'))->not()->toBeNull()
        ->and($default->added('default_hidden_columns'))->toBeNull()
        ->and($default->added('default_hidden_meta_boxes'))->toBeNull()
        ->and($none->calls)->toBe([])
        ->and($all->added('default_hidden_columns'))->not()->toBeNull()
        ->and($all->added('default_hidden_meta_boxes'))->not()->toBeNull();
});

it('adds the per page filters once the content types are registered', function (): void {
    Wp::$postTypes = ['post', 'page'];
    Wp::$taxonomies = ['category'];
    $hooks = registered(new ScreenModule);
    $init = $hooks->added('admin_init');
    assert(is_callable($init));
    $init();
    $filters = array_values(array_filter(array_column($hooks->calls, 1), static fn (string $hook): bool => str_ends_with($hook, '_per_page')));

    expect($filters)->toBe(['users_per_page', 'upload_per_page', 'edit_post_per_page', 'edit_page_per_page', 'edit_category_per_page']);
});

it('gives the default number of items per page, until the user saves one', function (): void {
    $filter = ScreenModule::perPage('edit_post_per_page', 50);

    expect($filter(20))->toBe(50);

    Wp::$userOptions['edit_post_per_page'] = '10';

    expect($filter(10))->toBe(10);

    Wp::$userOptions['edit_post_per_page'] = '0';

    expect($filter(20))->toBe(50);
});

it('hides the columns by default, unless the user saved a choice for the screen', function (): void {
    $filter = ScreenModule::hiddenByDefault(['author', 'tags'], 'manage%scolumnshidden');
    $screen = (object) ['id' => 'edit-post'];

    expect($filter(['tags'], $screen))->toBe(['tags', 'author'])
        ->and($filter([], $screen))->toBe(['author', 'tags'])
        ->and($filter('not a list', $screen))->toBe('not a list')
        ->and($filter(['x'], null))->toBe(['x']);

    Wp::$userOptions['manageedit-postcolumnshidden'] = [];

    expect($filter([], $screen))->toBe([]);
});

it('hides the meta boxes by default, unless the user saved a choice for the screen', function (): void {
    $filter = ScreenModule::hiddenByDefault(['postcustom'], 'metaboxhidden_%s');
    $screen = (object) ['id' => 'page'];

    expect($filter(['slugdiv'], $screen))->toBe(['slugdiv', 'postcustom']);

    Wp::$userOptions['metaboxhidden_page'] = ['slugdiv'];

    expect($filter(['slugdiv'], $screen))->toBe(['slugdiv']);
});

it('widens the menu where it is open, in the four places core writes its width and the Woo header', function (): void {
    $css = static fn (int $width): string => PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'filter_tabs' => false, 'status_pills' => false, 'menu_width' => $width]));

    expect($css(240))->toContain('@media (min-width:961px)', 'body.wp-admin:not(.folded) #adminmenuwrap', '#adminmenu{width:240px}', '.wp-not-current-submenu .wp-submenu{inset-inline-start:calc(100% + 12px)}', '#adminmenu>li{margin-inline:12px}', '#adminmenu a.menu-top{box-shadow:none}', 'li.menu-top:not(.current,.wp-has-current-submenu):hover', 'li.menu-top.wp-has-current-submenu:hover{background-color:transparent}', 'color-mix(in srgb,white 10%,transparent)', 'a.wp-has-current-submenu::after', 'li.menu-top::after{display:none}', '.wp-menu-open .wp-submenu{background:transparent}', '.wp-submenu li>a{box-shadow:none}', '.wp-submenu li>a{border-inline-start:0;border-radius:6px', '.wp-submenu li.current>a{background:color-mix', '.wp-not-current-submenu .wp-submenu{min-width:180px;padding:6px;border:0;border-radius:0;border-start-end-radius:8px;border-end-end-radius:8px', '#collapse-menu{margin-block-start:auto}', '#wpadminbar{box-sizing:border-box;padding-inline:12px}', '#wpfooter{margin-inline-start:240px}', 'calc(100% - 240px)')
        ->and($css(1000))->toContain('width:400px')->not->toContain('1000px')
        ->and($css(160))->toBe('')
        ->and($css(0))->toBe('');
});

it('declares the screen module as off by default and supported', function (): void {
    expect((new ScreenModule)->isSupported())->toBeTrue()
        ->and(ModuleKey::Screen->enabledByDefault())->toBeFalse();
});

it('hooks the polish styles and the status pills only for the options that are set', function (): void {
    $on = registered(new PolishModule);
    $cards = registered(new PolishModule, new ModuleSettings(ModuleKey::Polish, true, ['cards' => true, 'primary_actions' => false, 'screen_links' => false, 'status_pills' => false]));
    $pills = registered(new PolishModule, new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'status_pills' => true]));
    $none = registered(new PolishModule, new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'status_pills' => false]));

    expect($on->added('admin_print_styles'))->not()->toBeNull()
        ->and($on->added('post_states_html'))->not()->toBeNull()
        ->and($cards->added('admin_print_styles'))->not()->toBeNull()
        ->and($cards->added('post_states_html'))->toBeNull()
        ->and($pills->added('post_states_html'))->not()->toBeNull()
        ->and($none->calls)->toBe([]);
});

it('gives the boxes and the tables one line and one radius, and keeps the sticky header working', function (): void {
    $css = static fn (array $options): string => PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...ModuleKey::Polish->defaultOptions(), ...$options]));

    expect($css(['primary_actions' => false, 'status_pills' => false]))->toContain('.postbox', '.card', '.plugin-card', '.widefat', 'var(--comb-radius,6px)', 'overflow:clip', 'border-radius:var(--comb-radius,6px);border-color:var(--wpds-color-stroke-surface-neutral,#c3c4c7)', '.search-box input[type=search]', 'min-height:36px', 'body.wp-admin.wp-core-ui input[type=search]', 'body.wp-admin .notice,body.wp-admin div.updated')
        ->not()->toContain('overflow:hidden')->not()->toContain('comb-pill')
        ->and($css(['cards' => false, 'status_pills' => false]))->toContain('.wp-heading-inline+.page-title-action', 'margin-inline-start:12px', 'var(--wp-admin-theme-color,AccentColor)', 'darker-10')->not()->toContain('.postbox')
        ->and($css(['cards' => false, 'primary_actions' => false]))->toContain('.comb-pill--draft', '.comb-pill--future')->not()->toContain('.postbox')
        ->and($css(['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'filter_tabs' => false, 'status_pills' => false, 'menu_width' => 0, 'folded_width' => 0]))->toBe('');
});

it('puts the content on a panel with a rounded corner drawn in the colour of the menu', function (): void {
    $off = ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'status_pills' => false, 'menu_width' => 0];
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'content_panel' => true]));

    expect($css)->toContain('@media (min-width:783px){', '--comb-page:Canvas;background:Canvas', '#adminmenuback::after{', 'inset-inline-start:100%', '.rtl #adminmenuback::after', 'background-color:inherit', 'radial-gradient(circle at 100% 100%,transparent var(--wpds-border-radius-xl,12px),black 0)')
        ->and(PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'content_panel' => false])))->toBe('');
});

it('turns the filters above a list into a segmented control, hiding the pipes with a zero font size', function (): void {
    $off = ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'status_pills' => false, 'menu_width' => 0];
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'filter_tabs' => true]));

    expect($css)->toContain('.subsubsub li{margin:0;font-size:0', 'body.wp-admin .subsubsub a.current{color:inherit;font-weight:400;background:Canvas;border-color:var(--comb-line,')
        ->and(PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'filter_tabs' => false])))->toBe('');
});

it('gives the rows of the lists one height, one line, no zebra and a faint accent under the pointer', function (): void {
    $off = ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'status_pills' => false, 'menu_width' => 0];
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'table_rows' => true]));

    expect($css)->toContain('@media (min-width:783px){.wp-list-table tbody>tr>*{height:var(--comb-row-height,48px)', 'border-block-end:1px solid var(--comb-line,', '.wp-list-table.widefat{border:0;border-radius:0', '.wp-list-table.widefat td,.wp-list-table.widefat th{font-size:14px}', 'background:var(--comb-page,#f0f0f1)', '.wp-list-table.striped>tbody>tr:nth-child(odd):where(:not(.active,.inactive,.update,.plugin-update-tr)){background-color:transparent}', '.wp-list-table.widefat>tbody>tr:hover:not(.active,.inactive,.update,.plugin-update-tr){background-color:color-mix(in srgb,var(--wp-admin-theme-color,currentColor) 5%')
        ->and(PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, 'table_rows' => false])))->toBe('');
});

it('prints polish styles that set no colour of their own', function (): void {
    ob_start();
    PolishModule::printStyles(ModuleSettings::defaults(ModuleKey::Polish)->switched(true));
    $css = (string) ob_get_clean();

    expect($css)->toStartWith('<style id="comb-polish">')
        ->and($css)->not()->toMatch('/#[0-9a-f]{3,6}\b(?!\s*[;,)])|rgb\(|rgba\(|hsl\(/i');
});

it('turns the states after a title into one pill each, with the slug in a class', function (): void {
    $html = ' &mdash; <span class=\'post-state\'>Draft, </span><span class=\'post-state\'>Sticky</span>';
    $pills = PolishModule::pills($html, ['draft' => 'Draft', 'sticky' => 'Sticky']);

    expect($pills)->toBe(' <span class="post-state comb-pill comb-pill--draft">Draft</span><span class="post-state comb-pill comb-pill--sticky">Sticky</span>')
        ->and($pills)->not()->toContain('&mdash;')->not()->toContain(', ')
        ->and(PolishModule::pills('', []))->toBe('')
        ->and(PolishModule::pills('x', ['a b"><' => 'Odd']))->toContain('comb-pill--ab');
});

it('hooks the regrouping for a shop alone, and only gives an immersion when the shop has two entries', function (): void {
    $shop = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'shop' => 'group']));
    $off = registered(new MenuModule, new ModuleSettings(ModuleKey::Menu, true, ['content' => false, 'shop' => 'off']));
    $settings = new ModuleSettings(ModuleKey::Menu, true, ['shop_include' => [], 'shop_exclude' => [], 'labels' => []]);
    $menu = [
        26 => ['Products', 'edit_products', 'edit.php?post_type=product', '', 'menu-top', 'menu-posts-product', ''],
        55 => ['WooCommerce', 'manage_woocommerce', 'woocommerce', '', 'menu-top', 'toplevel_page_woocommerce', ''],
    ];

    expect($shop->added('parent_file'))->not()->toBeNull()
        ->and($off->added('parent_file'))->toBeNull()
        ->and(MenuModule::immersion($settings, $menu))->toBe(['members' => ['woocommerce', 'edit.php?post_type=product'], 'back' => 'Dashboard'])
        ->and(MenuModule::immersion($settings, [55 => $menu[55]]))->toBeNull()
        ->and(MenuModule::immersion($settings, []))->toBeNull();
});

it('puts the ID of a post first among its row actions, once, and leaves what it cannot read alone', function (): void {
    $post = new WP_Post(42, 'page');
    $actions = ['edit' => '<a>Edit</a>', 'trash' => '<a>Trash</a>'];

    expect(ListsModule::rowId($actions, $post))->toBe(['comb-id' => 'ID: 42', ...$actions])
        ->and(array_key_first(ListsModule::rowId($actions, $post)))->toBe('comb-id')
        ->and(ListsModule::rowId(['id' => 'ID: 42', ...$actions], $post))->toBe(['id' => 'ID: 42', ...$actions])
        ->and(ListsModule::rowId(ListsModule::rowId($actions, $post), $post))->toBe(['comb-id' => 'ID: 42', ...$actions])
        ->and(ListsModule::rowId($actions, null))->toBe($actions)
        ->and(ListsModule::rowId($actions, new stdClass))->toBe($actions)
        ->and(ListsModule::rowId('not an array', $post))->toBe('not an array');
});

it('hooks the row IDs on the lists of posts, pages and media, last, and only when the option is on', function (): void {
    $on = registered(new ListsModule);
    $off = registered(new ListsModule, new ModuleSettings(ModuleKey::Lists, true, ['row_ids' => false, 'row_actions' => false, 'sticky_save' => false, 'sticky_header' => false, 'density' => 'comfortable']));

    expect($on->priority('post_row_actions'))->toBe(PHP_INT_MAX)
        ->and($on->priority('page_row_actions'))->toBe(PHP_INT_MAX)
        ->and($on->priority('media_row_actions'))->toBe(PHP_INT_MAX)
        ->and($off->calls)->toBe([]);
});

it('turns Screen Options and Help into two icons, with their text kept as a tooltip', function (): void {
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => true, 'status_pills' => false]));
    $on = registered(new PolishModule);
    $off = registered(new PolishModule, new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'status_pills' => false]));
    ob_start();
    PolishModule::printTitles();
    $script = (string) ob_get_clean();

    expect($css)->toContain('#screen-meta-links', 'font-size:0', '\\f111', '\\f223', '#contextual-help-link', 'visibility:visible!important', 'position:sticky;top:var(--wp-admin--admin-bar--height,32px)', 'order:-1', '--comb-bar-extra:32px', '.show-settings.screen-meta-active')->not()->toContain('.postbox')
        ->and($on->added('admin_print_footer_scripts'))->not()->toBeNull()
        ->and($off->added('admin_print_footer_scripts'))->toBeNull()
        ->and($script)->toContain('<script id="comb-polish-script">', '.show-settings', 'b.title=', 'MutationObserver');
});

it('registers the Pollora scheme, serves its stylesheet and makes it the default', function (): void {
    $on = registered(new SchemeModule);
    $off = registered(new SchemeModule, new ModuleSettings(ModuleKey::Scheme, true, ['default' => false]));

    expect($on->added('admin_init'))->not()->toBeNull()
        ->and($on->added('wp_ajax_comb_scheme'))->not()->toBeNull()
        ->and($on->added('get_user_option_admin_color'))->not()->toBeNull()
        ->and($on->added('personal_options_update'))->not()->toBeNull()
        ->and($on->added('edit_user_profile_update'))->not()->toBeNull()
        ->and($on->added('wp_ajax_save-user-color-scheme'))->not()->toBeNull()
        ->and($on->priority('wp_ajax_save-user-color-scheme'))->toBe(0)
        ->and($off->added('admin_init'))->not()->toBeNull()
        ->and($off->added('wp_ajax_comb_scheme'))->not()->toBeNull()
        ->and($off->added('get_user_option_admin_color'))->toBeNull()
        ->and($off->added('personal_options_update'))->toBeNull()
        ->and($off->added('wp_ajax_save-user-color-scheme'))->toBeNull();
});

it('ships a stylesheet that sets the custom properties the editor and the buttons read', function (): void {
    $css = SchemeModule::css();

    expect($css)->toContain('body.admin-color-pollora')
        ->and($css)->toContain('--wp-admin-theme-color:rgb(203, 0, 96)')
        ->and($css)->toContain('--wp-admin-theme-color-darker-10:')
        ->and($css)->toContain('--wp-admin-theme-color-darker-20:')
        ->and($css)->toContain('--wp-admin-theme-color--rgb:203, 0, 96')
        ->and($css)->toContain('--comb-action-gradient:linear-gradient(135deg, #fb196d')
        ->and($css)->toContain('--comb-action-gradient-hover:linear-gradient')
        ->and($css)->toContain('--comb-action-border:transparent')
        ->and($css)->toContain('--comb-action-text-shadow:')
        ->and($css)->toContain('--comb-surface:')
        ->and($css)->toContain('--comb-line:')
        ->and($css)->toContain('#adminmenu')
        ->and($css)->toContain('#wpadminbar')
        ->and($css)->not()->toContain('url(http');
});

it('describes the scheme for the picker: four swatches, and three icon colours', function (): void {
    expect(SchemeModule::swatches())->toHaveCount(4)->each->toMatch('/^#[0-9a-f]{6}$/')
        ->and(array_keys(SchemeModule::iconColors()))->toBe(['base', 'focus', 'current']);
});

it('takes the scheme over only once it is registered, and for a user who has none or the core default', function (): void {
    $previous = $GLOBALS['_wp_admin_css_colors'] ?? null;

    try {
        unset($GLOBALS['_wp_admin_css_colors']);
        expect(SchemeModule::choose('modern', 'admin_color', null))->toBe('modern');

        $GLOBALS['_wp_admin_css_colors'] = ['modern' => new stdClass, 'fresh' => new stdClass, 'pollora' => new stdClass];
        expect(SchemeModule::choose('modern', 'admin_color', null))->toBe('pollora')
            ->and(SchemeModule::choose(false, 'admin_color', null))->toBe('pollora')
            ->and(SchemeModule::choose('fresh', 'admin_color', null))->toBe('fresh')
            ->and(SchemeModule::choose('midnight', 'admin_color', null))->toBe('midnight');

        // Before WordPress 7 the default is Fresh.
        $GLOBALS['_wp_admin_css_colors'] = ['fresh' => new stdClass, 'pollora' => new stdClass];
        expect(SchemeModule::choose('fresh', 'admin_color', null))->toBe('pollora');
    } finally {
        if ($previous === null) {
            unset($GLOBALS['_wp_admin_css_colors']);
        } else {
            $GLOBALS['_wp_admin_css_colors'] = $previous;
        }
    }
});

it('versions the stylesheet by the date of its file', function (): void {
    expect(SchemeModule::version())->toBe((string) filemtime(dirname(__DIR__, 4).'/resources/scheme/pollora.css'));
});

it('does not force the light page colour onto the roots that carry their own theme', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 4).'/resources/scheme/pollora.css');

    expect($css)->toContain('--wpds-color-background-surface-neutral-weak:#f5f1f0')
        ->and($css)->not->toContain('--wpds-color-background-surface-neutral-weak:#f5f1f0!important');
});

it('measures a quantity against its limit and picks the tone of its gauge', function (): void {
    expect((new Meter(0, 0))->percent())->toBe(0.0)
        ->and((new Meter(50, 100))->tone())->toBe('ok')
        ->and((new Meter(70, 100))->tone())->toBe('warn')
        ->and((new Meter(95, 100))->tone())->toBe('bad')
        ->and((new Meter(500, 100))->percent())->toBe(100.0)
        ->and([Meter::bytes(512), Meter::bytes(33554432), Meter::bytes(1610612736)])->toBe(['512 B', '32 MB', '1.5 GB']);
});

it('gives the text of a dashboard widget in the locale, the configuration having the last word', function (): void {
    expect(Labels::text('Quick Actions', [], 'fr_FR'))->toBe('Actions rapides')
        ->and(Labels::text('Content', [], 'fr_FR'))->toBe('Contenus')
        ->and(Labels::text('Quick Actions', [], 'ja'))->toBe('Quick Actions')
        ->and(Labels::text('Quick Actions', ['Quick Actions' => ['fr' => 'Raccourcis']], 'fr_FR'))->toBe('Raccourcis')
        ->and(Labels::resolve('Settings', [], 'fr_FR'))->toBe('Settings');
});

it('draws the widgets of the dashboard from plain data, with every text escaped', function (): void {
    $tiles = DashboardWidgets::tiles([['label' => 'A <b>', 'url' => 'https://example.org/?a=1&b=2', 'icon' => 'edit']]);
    $texts = ['check' => 'Check', 'all' => 'All', 'checkUrl' => '/c', 'allUrl' => '/a', 'none' => 'Nothing'];
    $items = [['name' => 'P', 'from' => '1', 'to' => '2', 'icon' => 'admin-plugins'], ['name' => 'Q', 'from' => '1', 'to' => '2', 'icon' => 'admin-plugins']];

    expect($tiles)->toContain('A &lt;b&gt;', 'a=1&amp;b=2', 'dashicons-edit')->not()->toContain('<b>')
        ->and(DashboardWidgets::updates([], 5, $texts))->toContain('Nothing')->not()->toContain('comb-list')
        ->and(DashboardWidgets::updates($items, 1, $texts))->toContain('<strong>P</strong>', '1 &rarr; 2', 'href="/a"')->not()->toContain('<strong>Q</strong>')
        ->and(DashboardWidgets::server([['label' => 'PHP', 'value' => '8.3']], [['label' => 'Memory', 'meter' => new Meter(32, 100)]]))->toContain('comb-meter--ok', 'style="width:32%"', '32 B / 100 B')
        ->and(DashboardWidgets::content([['label' => 'Posts', 'url' => '/p', 'published' => 3, 'draft' => 1, 'future' => 0]], ['published' => 'Published', 'draft' => 'Drafts', 'future' => 'Scheduled']))->toContain('<td>3</td>', 'Scheduled')
        ->and(DashboardWidgets::badge(0))->toBe('')
        ->and(DashboardWidgets::badge(7, 'warn'))->toContain('comb-badge--warn', '>7<')
        ->and(DashboardWidgets::title('A & B', ' <i>'))->toBe('A &amp; B <i>');
});

it('registers the dashboard widgets and styles, and prints the styles of the options that are on', function (): void {
    $hooks = registered(new DashboardModule);

    expect(array_column($hooks->calls, 1))->toContain('wp_dashboard_setup', 'admin_print_styles');

    $off = ['style' => false, 'quick_actions' => false, 'updates' => false, 'server_health' => false, 'content' => false];

    expect(DashboardWidgets::css(false, false))->toBe('')
        ->and(DashboardWidgets::css(false, true))->toContain('#dashboard-widgets .postbox{padding:4px', 'border-radius:16px', '.activity-block:last-child', '#dashboard_activity>.inside{padding-block-end:0}', 'body.index-php #wpbody-content>.wrap>h1{', '.handle-actions{opacity:0', '.postbox-header .hndle{padding:10px 12px;font-size:14px;font-weight:600}')
        ->and(DashboardWidgets::css(true, false))->toContain('#dashboard-widgets #comb_quick_actions>.inside,#dashboard-widgets #comb_updates>.inside', '.hndle:has(.comb-badge){justify-content:flex-start}', '.comb-tiles{display:grid', 'var(--comb-line,')
        ->and(ModuleKey::Dashboard->defaultOptions())->toMatchArray([...array_map(static fn (bool $v): bool => ! $v, $off), 'updates_shown' => 5])
        ->and(ModuleKey::Dashboard->isIntOption('updates_shown'))->toBeTrue()
        ->and(ModuleKey::Dashboard->isLabelsOption('labels'))->toBeTrue()
        ->and(ModuleKey::Dashboard->enabledByDefault())->toBeFalse();
});

it('puts the site head in the admin bar and the user card in the menu, each on its own option', function (): void {
    $base = ModuleSettings::defaults(ModuleKey::Menu)->switched(true)->with('content', false);
    $both = registered(new MenuModule, $base);
    $head = registered(new MenuModule, $base->with('user_card', false));
    $card = registered(new MenuModule, $base->with('site_header', false));
    $neither = registered(new MenuModule, $base->with('site_header', false)->with('user_card', false));

    expect($both->added('adminmenu'))->not()->toBeNull()
        ->and($both->priority('admin_bar_menu'))->toBe(1)
        ->and($both->added('admin_print_footer_scripts'))->not()->toBeNull()
        ->and($both->added('admin_print_styles'))->not()->toBeNull()
        ->and($head->added('admin_bar_menu'))->not()->toBeNull()
        ->and($head->added('adminmenu'))->toBeNull()
        ->and($card->added('adminmenu'))->not()->toBeNull()
        ->and($card->added('admin_bar_menu'))->toBeNull()
        ->and($card->added('admin_print_footer_scripts'))->toBeNull()
        ->and($neither->calls)->toBe([]);

    $callback = $both->added('admin_body_class');
    expect($callback)->toBeCallable()
        ->and($callback(' wp-admin'))->toBe(' wp-admin comb-has-head comb-has-user')
        ->and($callback(42))->toBe(42);
});

it('draws the site head, the fold button and the user card without calling WordPress', function (): void {
    $head = SidebarChrome::headTitle('Café <b>&</b> Co', null);
    $icon = SidebarChrome::headTitle('Site', 'https://example.test/i.png');
    $card = SidebarChrome::userCard('A <i>B</i>', 'Editor', '<img class="avatar">', 'https://example.test/profile', [['label' => 'Log Out', 'url' => 'https://example.test/out?a=1&b=2', 'icon' => 'logout']]);

    expect($head)->toContain('comb-site-head__icon--letter')->toContain('>C<')->toContain('Café &lt;b&gt;&amp;&lt;/b&gt; Co')->not()->toContain('<b>')
        ->and($icon)->toContain('src="https://example.test/i.png"')->not()->toContain('--letter')
        ->and(SidebarChrome::foldTitle('Collapse <Menu>'))->toContain('Collapse &lt;Menu&gt;')->toContain('comb-fold__icon')
        ->and(SidebarChrome::script())->toContain('#wp-admin-bar-comb-fold')->toContain('collapse-button')
        ->and($card)->toContain('A &lt;i&gt;B&lt;/i&gt;')->toContain('<img class="avatar">')->toContain('Editor')
        ->and($card)->toContain('href="https://example.test/out?a=1&amp;b=2"')->toContain('class="wp-submenu comb-user__menu"')->toContain('comb-user__icon')
        ->and(SidebarChrome::userCard('A', '', '', 'https://example.test/p', []))->not()->toContain('comb-user__role');
});

it('keeps only the actions of the account that have a text and an address', function (): void {
    expect(SidebarChrome::actions([['label' => 'A', 'url' => '/a'], ['label' => '', 'url' => '/b'], ['label' => 'C'], 'x', ['label' => 1, 'url' => '/d']]))->toBe([['label' => 'A', 'url' => '/a', 'icon' => '']])
        ->and(SidebarChrome::actions('nope'))->toBe([]);
});

it('shows the blocks of the menu from 961 pixels only, and keeps the bar as it is below', function (): void {
    $css = SidebarChrome::css();

    expect($css)->toContain('#wpadminbar #wp-admin-bar-comb-site-head,#wpadminbar #wp-admin-bar-comb-fold,#adminmenu .comb-user{display:none}')
        ->and($css)->toContain('position:fixed;inset-block-end:0', '--wp-admin--admin-bar--height:48px', 'var(--comb-menu-width,160px)')
        ->and($css)->toContain('@media (min-width:961px){')
        ->and(strpos($css, '#wp-admin-bar-site-name'))->toBeGreaterThan(strpos($css, '@media (min-width:961px){'))
        ->and(strpos($css, '#wp-admin-bar-my-account'))->toBeGreaterThan(strpos($css, '@media (min-width:961px){'))
        ->and($css)->not()->toMatch('/#[0-9a-f]{3,6}\b(?!\s*[;,)])|rgb\(|rgba\(|hsl\(/i');
});

it('gives the folded menu the same plain look as the open one: no arrow, no bar on the side, a rounded fly-out', function (): void {
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'filter_tabs' => false, 'status_pills' => false, 'menu_width' => 0, 'folded_width' => 64]));

    expect($css)->toContain('body.wp-admin.folded #adminmenuwrap', 'body.wp-admin.folded #adminmenu a.menu-top{box-shadow:none}', 'body.wp-admin.folded #adminmenu li.menu-top::after{display:none}', 'body.wp-admin.folded #adminmenu .wp-submenu{min-width:180px', 'border-radius:8px', 'wp-has-current-submenu .wp-submenu .wp-submenu-head{background:transparent}', '.wp-submenu-head{margin:0 0 2px;padding:6px 12px;border-inline-start:0;box-shadow:none');
});

it('keeps the bar items inside the bar: border-box items, and the left list floats so the right one stays on the same line', function (): void {
    $css = SidebarChrome::css();

    expect($css)->toContain('align-items:center;box-sizing:border-box;height:var(--wp-admin--admin-bar--height', '#wp-admin-bar-root-default{float:left;gap:4px;height:var(--wp-admin--admin-bar--height', '#wp-admin-bar-root-default>li>.ab-sub-wrapper{top:100%', '#wp-admin-bar-root-default>li:not([class*="site-status-badge"])>.ab-item{height:36px;line-height:36px}');
});

it('gives the sub-menus of the top bar the corners and the hover of the side menu fly-outs', function (): void {
    $css = PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'filter_tabs' => false, 'status_pills' => false, 'menu_width' => 240, 'folded_width' => 0]));

    expect($css)->toContain('#wpadminbar .ab-sub-wrapper{min-width:180px;border-radius:0 0 8px 8px', '.ab-top-menu>li>.ab-item{box-sizing:border-box;height:36px;border-radius:8px}', '.ab-submenu .ab-item{border-radius:6px', '#wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li:hover>.ab-item .ab-label', '.ab-item:focus::before{color:inherit}');
});

it('ties the bar and the menu to the content with a small corner drawn from the menu colour', function (): void {
    $css = SidebarChrome::css();

    expect($css)->toContain('#adminmenuwrap::after{content:"";position:absolute', 'background:inherit', 'radial-gradient(circle at 100% 100%,transparent 11.5px,black 12px)', 'body.wp-admin.rtl.comb-has-head #adminmenuwrap::after');
});

it('paints the Site Editor background with the colour of the bar when it is given one, and only a hex colour', function (): void {
    expect(SidebarChrome::css('#1d142a'))->toContain('.edit-site-layout{background-color:#1d142a}')
        ->and(SidebarChrome::css())->not()->toContain('.edit-site-layout')
        ->and(SidebarChrome::css('red;}body{display:none'))->not()->toContain('.edit-site-layout');
});

it('moves the fixed header of WooCommerce under the taller admin bar', function (): void {
    expect(SidebarChrome::css())->toContain('.woocommerce-layout__header{top:var(--wp-admin--admin-bar--height,32px)}');
});

it('keeps a group open while one of its rows is current, with a script that watches the menu classes', function (): void {
    $js = AdminMenuRegrouping::keepOpenScript();

    expect($js)->toContain('li.menu-top.comb-group', 'wp-has-current-submenu', 'wp-menu-open', 'MutationObserver')
        ->and($js)->not()->toContain('</script>');
});
