<?php

declare(strict_types=1);

use Pollora\Comb\Comb;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;

/*
 * The package on a real WordPress, as Composer loads it: booted on muplugins_loaded with the defaults. A removal at
 * the wrong priority removes nothing, which only a real WordPress shows.
 */

function headOutput(): string
{
    ob_start();
    wp_head();
    wp_footer();

    return (string) ob_get_clean();
}

it('booted on muplugins_loaded, with the defaults', function (): void {
    expect(Comb::report()?->error)->toBeNull()
        ->and(Comb::isActive('head_links'))->toBeTrue()
        ->and(Comb::isActive('emoji'))->toBeTrue()
        ->and(Comb::isActive('self_pings'))->toBeTrue()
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
    $GLOBALS['wp_query'] = new WP_Query(['p' => $post]);
    $GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];

    $html = headOutput();

    expect($html)->not()->toContain("rel='shortlink'")
        ->not()->toContain('api.w.org')
        ->not()->toContain('wpemojiSettings')
        ->and(apply_filters('x_redirect_by', 'WordPress', 302, '/'))->toBeFalse();

    wp_delete_post($post, true);
});

it('turned the random content redirect off and flushed its rules', function (): void {
    if (! function_exists('wp_is_random_content_redirect_enabled')) {
        expect(Comb::isActive('random_content'))->toBeFalse();

        return;
    }

    update_option('permalink_structure', '/%postname%/');
    do_action('wp_loaded');

    expect(wp_is_random_content_redirect_enabled())->toBeFalse()
        ->and((new WordPressRewriteRules)->hasRandomContentRule())->toBeFalse()
        ->and(get_option(WordPressRewriteRules::OPTION))->toBeString();
});

it('keeps a post from pinging the site itself', function (): void {
    $links = [home_url('/hello/'), 'https://example.org/'];
    $pung = [];
    do_action_ref_array('pre_ping', [&$links, &$pung, 1]);

    expect($links)->toBe(['https://example.org/']);
});
