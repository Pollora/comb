<?php

declare(strict_types=1);

use Pollora\Comb\Bootstrap;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Domain\Settings\Settings;
use Pollora\Comb\Infrastructure\WordPress\Modules\FeedsModule;
use Pollora\Comb\Infrastructure\WordPress\Modules\HeadLinksModule;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Comb\Tests\Support\Wp;

it('says nothing is active before it boots', function (): void {
    expect(Comb::report())->toBeNull()
        ->and(Comb::isActive('head_links'))->toBeFalse();
});

it('boots once, with the defaults, through the WordPress plugin API', function (): void {
    Comb::boot();
    $calls = count(Wp::$calls);
    Comb::boot();

    expect(Comb::isActive('head_links'))->toBeTrue()
        ->and(Comb::isActive('emoji'))->toBeTrue()
        ->and(Comb::isActive('feeds'))->toBeFalse()
        ->and(Comb::isActive('random_content'))->toBe(function_exists('wp_is_random_content_redirect_enabled'))
        ->and(Comb::isActive('no_such_module'))->toBeFalse()
        ->and(count(Wp::$calls))->toBe($calls)
        ->and(array_column(Wp::$calls, 1))->toContain('site_status_tests', 'debug_information', 'wp_loaded', 'wp_head');
});

it('applies the given settings and modules', function (): void {
    $hooks = new RecordingHooks;

    Comb::boot(Settings::of(true, new ModuleSettings(ModuleKey::Feeds, true, [])), $hooks, [new FeedsModule, new HeadLinksModule]);

    expect(Comb::report()?->active())->toBe([ModuleKey::HeadLinks, ModuleKey::Feeds])
        ->and(Comb::report()?->state(ModuleKey::Emoji))->toBe(ModuleState::Unavailable)
        ->and(Wp::$calls)->toBe([]);
});

it('flushes the rewrite rules once the site has loaded, when their state changed', function (): void {
    $hooks = new RecordingHooks;
    Comb::boot(Settings::defaults(), $hooks, []);

    $sync = $hooks->added('wp_loaded');
    assert(is_callable($sync));
    $sync();
    $sync();

    expect(Wp::$flushes)->toBe(1)
        ->and(Wp::$options)->toHaveKey(WordPressRewriteRules::OPTION)
        ->and(Wp::$autoload[WordPressRewriteRules::OPTION])->toBeTrue();
});

it('changes nothing when the configuration cannot be read', function (): void {
    $hooks = new RecordingHooks;
    Wp::$config = ['emoji' => 'yes'];

    Comb::boot(null, $hooks);

    expect(Comb::report()?->error)->toBe('The setting "emoji" must be true, false or an array of options.')
        ->and(Comb::isActive('head_links'))->toBeFalse()
        ->and(array_column($hooks->calls, 1))->toBe(['site_status_tests', 'debug_information']);
});

it('reads the settings of the site being served', function (): void {
    Wp::$blogId = 4;
    Wp::$config = ['sites' => [4 => ['head_links' => false]]];

    Comb::boot(null, new RecordingHooks);

    expect(Comb::isActive('head_links'))->toBeFalse()
        ->and(Comb::isActive('emoji'))->toBeTrue();
});

it('was scheduled on muplugins_loaded when Composer loaded it, before WordPress', function (): void {
    $callbacks = $GLOBALS['wp_filter']['muplugins_loaded'][0] ?? [];

    expect($callbacks)->toContain(['function' => [Comb::class, 'boot'], 'accepted_args' => 0]);
});

it('schedules the boot on the hook once WordPress is loaded, or boots at once when the hook is past', function (): void {
    Bootstrap::schedule();

    expect(Wp::$calls)->toBe([['add_action', 'muplugins_loaded', [Comb::class, 'boot'], 0, 0]])
        ->and(Comb::report())->toBeNull();

    Wp::$calls = [];
    Wp::$did['muplugins_loaded'] = 1;
    Bootstrap::schedule();

    expect(Comb::report())->not()->toBeNull();
});

it('declares wp comb in WP-CLI only', function (): void {
    expect(WP_CLI::$commands)->toBe([]);

    $output = runPhp(<<<'PHP'
        define('WP_CLI', true);
        Pollora\Comb\Bootstrap::schedule();
        echo json_encode(WP_CLI::$commands);
        PHP);

    expect($output)->toBe('{"comb":"Pollora\\\\Comb\\\\Infrastructure\\\\WpCli\\\\CombCommand"}');
});
