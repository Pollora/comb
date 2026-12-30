<?php

declare(strict_types=1);

use Pollora\Comb\Application\RewriteSync;
use Pollora\Comb\Comb;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;

require_once __DIR__.'/helpers.php';

/*
 * The package on a real WordPress, as Composer loads it: booted on muplugins_loaded with the defaults. A removal at
 * the wrong priority removes nothing, which only a real WordPress shows.
 */

function headOutput(int $post): string
{
    $wp = $GLOBALS['wp'];
    assert($wp instanceof WP);
    $wp->main(['p' => (string) $post]);

    // A web request names its host; the CLI does not, and wp_resource_hints() reads SERVER_NAME without a guard.
    $serverName = $_SERVER['SERVER_NAME'] ?? null;
    $_SERVER['SERVER_NAME'] = (string) parse_url(home_url(), PHP_URL_HOST);

    // wp_head() only: since WordPress 7.0 the emoji script is scheduled there and printed in the footer.
    ob_start();

    try {
        wp_head();
    } finally {
        $html = (string) ob_get_clean();

        if ($serverName === null) {
            unset($_SERVER['SERVER_NAME']);
        } else {
            $_SERVER['SERVER_NAME'] = $serverName;
        }
    }

    return $html;
}

it('booted on muplugins_loaded, with the defaults', function (): void {
    expect(Comb::report()?->error)->toBeNull()
        ->and(Comb::isActive('head_links'))->toBeTrue()
        ->and(Comb::isActive('emoji'))->toBeTrue()
        ->and(Comb::isActive('self_pings'))->toBeTrue()
        ->and(Comb::isActive('scheme'))->toBeTrue()
        ->and(Comb::isActive('feeds'))->toBeFalse();
});

it('took the core callbacks off their hooks', function (string $hook, string $callback): void {
    expect(has_action($hook, $callback))->toBeFalse();
})->with([
    ['wp_head', 'wp_shortlink_wp_head'],
    ['template_redirect', 'wp_shortlink_header'],
    ['wp_head', 'rest_output_link_wp_head'],
    ['template_redirect', 'rest_output_link_header'],
    ['wp_head', 'feed_links_extra'],
    ['wp_head', 'print_emoji_detection_script'],
    ['wp_enqueue_scripts', 'wp_enqueue_emoji_styles'],
    ['embed_head', 'print_emoji_detection_script'],
]);

it('left what other packages own alone', function (): void {
    expect(has_action('wp_head', 'feed_links'))->toBe(2)
        ->and(has_action('wp_head', 'rsd_link'))->not()->toBeFalse()
        ->and(has_filter('the_content_feed', 'wp_staticize_emoji'))->not()->toBeFalse()
        ->and(apply_filters('xmlrpc_methods', ['demo.sayHello' => 'this:sayHello']))->toHaveKey('demo.sayHello');
});

it('prints no shortlink, REST discovery link or emoji script', function (): void {
    $post = wp_insert_post(['post_title' => 'Comb', 'post_status' => 'publish']);

    $html = headOutput($post);

    expect($html)->not()->toContain("rel='shortlink'")
        ->not()->toContain('api.w.org')
        ->not()->toContain('wpemojiSettings')
        ->and(has_action('wp_print_footer_scripts', '_print_emoji_detection_script'))->toBeFalse()
        ->and(apply_filters('x_redirect_by', 'WordPress', 302, '/'))->toBeFalse();

    wp_delete_post($post, true);
});

it('turned the random content redirect off and flushed its rules', function (): void {
    if (! function_exists('wp_is_random_content_redirect_enabled')) {
        expect(Comb::isActive('random_content'))->toBeFalse();

        return;
    }

    $rules = new WordPressRewriteRules;
    $structure = (string) get_option('permalink_structure');

    try {
        // The control: without the module's filter, WordPress generates the rules.
        remove_filter('wp_enable_random_content_redirect', '__return_false', PHP_INT_MAX);
        usePermalinks('/%postname%/');
        $withoutModule = $rules->hasRandomContentRule();
        add_filter('wp_enable_random_content_redirect', '__return_false', PHP_INT_MAX);

        // The sync flushes once when the stored digest is missing or stale, and the rules are gone.
        delete_option(WordPressRewriteRules::OPTION);
        $report = Comb::report();
        assert($report !== null);
        $flushed = (new RewriteSync($rules))->sync($report);

        expect($withoutModule)->toBeTrue()
            ->and(wp_is_random_content_redirect_enabled())->toBeFalse()
            ->and($flushed)->toBeTrue()
            ->and($rules->hasRandomContentRule())->toBeFalse()
            ->and((new RewriteSync($rules))->sync($report))->toBeFalse();
    } finally {
        usePermalinks($structure);
    }
});

it('keeps a post from pinging the site itself', function (): void {
    $links = [home_url('/hello/'), 'https://example.org/'];
    $pung = [];
    do_action_ref_array('pre_ping', [&$links, &$pung, 1]);

    expect($links)->toBe(['https://example.org/']);
});
