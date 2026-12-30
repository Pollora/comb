<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Domain\Settings\Settings;

it('names the switch of each module after its key', function (): void {
    expect(ModuleKey::RandomContent->switchName())->toBe('COMB_RANDOM_CONTENT')
        ->and(ModuleKey::NiceSearch->switchName())->toBe('COMB_NICE_SEARCH');
});

it('marks the modules that change the rewrite rules', function (): void {
    $changing = array_values(array_filter(ModuleKey::cases(), static fn (ModuleKey $key): bool => $key->changesRewriteRules()));

    expect($changing)->toBe([ModuleKey::RandomContent, ModuleKey::Pings]);
});

it('gives the options of each module', function (): void {
    expect(ModuleKey::Pings->defaultOptions())->toBe(['outgoing' => true, 'incoming' => true, 'enclosures' => true])
        ->and(ModuleKey::Comments->defaultOptions())->toBe(['close' => true, 'hide_ui' => true, 'keep' => ['product']])
        ->and(ModuleKey::Admin->defaultOptions())->toBe(['dashboard' => true, 'footer' => true, 'prefetch' => true, 'post_by_email' => true, 'wp_logo' => true, 'available_tools' => true, 'admin_bar' => false])
        ->and(ModuleKey::Admin->enabledByDefault())->toBeFalse()
        ->and(ModuleKey::Admin->switchName())->toBe('COMB_ADMIN')
        ->and(ModuleKey::Menu->defaultOptions())->toBe(['content' => true, 'content_label' => 'Content', 'content_exclude' => [], 'content_only' => [], 'groups' => [], 'shop' => 'off', 'shop_label' => 'Shop', 'shop_include' => [], 'shop_exclude' => [], 'labels' => [], 'hide' => [], 'order' => [], 'rename' => [], 'site_header' => true, 'user_card' => true])
        ->and(ModuleKey::Menu->isGroupsOption('groups'))->toBeTrue()
        ->and(ModuleKey::Menu->isLabelsOption('labels'))->toBeTrue()
        ->and(ModuleKey::Menu->isMapOption('rename'))->toBeTrue()
        ->and(ModuleKey::Menu->isMapOption('hide'))->toBeFalse()
        ->and(ModuleKey::Admin->isGroupsOption('groups'))->toBeFalse()
        ->and(ModuleKey::Lists->defaultOptions())->toBe(['row_actions' => false, 'row_ids' => true, 'sticky_save' => true, 'sticky_header' => true, 'density' => 'comfortable'])
        ->and(ModuleKey::Lists->enabledByDefault())->toBeFalse()
        ->and(ModuleKey::Lists->choices('density'))->toBe(['comfortable', 'compact'])
        ->and(ModuleKey::Lists->choices('row_actions'))->toBeNull()
        ->and(ModuleKey::Menu->choices('shop'))->toBe(['off', 'group', 'immersive'])
        ->and(ModuleKey::Menu->choices('content'))->toBeNull()
        ->and(ModuleKey::Screen->defaultOptions())->toBe(['per_page' => 50, 'hidden_columns' => [], 'hidden_meta_boxes' => []])
        ->and(ModuleKey::Screen->enabledByDefault())->toBeFalse()
        ->and(ModuleKey::Polish->defaultOptions())->toBe(['cards' => true, 'primary_actions' => true, 'screen_links' => true, 'table_rows' => true, 'content_panel' => true, 'filter_tabs' => true, 'status_pills' => true, 'menu_width' => 240, 'folded_width' => 64])
        ->and(ModuleKey::Polish->enabledByDefault())->toBeFalse()
        ->and(ModuleKey::Polish->switchName())->toBe('COMB_POLISH')
        ->and(ModuleKey::Scheme->defaultOptions())->toBe(['default' => true])
        ->and(ModuleKey::Scheme->enabledByDefault())->toBeTrue()
        ->and(ModuleKey::Scheme->switchName())->toBe('COMB_SCHEME')
        ->and(ModuleKey::Screen->isIntOption('per_page'))->toBeTrue()
        ->and(ModuleKey::Screen->isIntOption('hidden_columns'))->toBeFalse()
        ->and(ModuleKey::Menu->isIntOption('per_page'))->toBeFalse()
        ->and(ModuleKey::Feeds->defaultOptions())->toBe([]);
});

it('reads an integer option, and 0 for what is not one', function (): void {
    $settings = new ModuleSettings(ModuleKey::Screen, true, ['per_page' => 25, 'hidden_columns' => ['author']]);

    expect($settings->int('per_page'))->toBe(25)
        ->and($settings->int('hidden_columns'))->toBe(0)
        ->and($settings->int('missing'))->toBe(0);
});

it('reads an option of the wrong kind as empty', function (): void {
    $settings = new ModuleSettings(ModuleKey::Comments, true, ['close' => true, 'keep' => ['product']]);

    expect($settings->flag('keep'))->toBeFalse()
        ->and($settings->flag('missing'))->toBeFalse()
        ->and($settings->list('close'))->toBe([])
        ->and($settings->list('missing'))->toBe([])
        ->and($settings->choice('close'))->toBe('')
        ->and($settings->choice('missing'))->toBe('');
});

it('keeps the defaults of the modules it is not given', function (): void {
    $settings = Settings::of(true, new ModuleSettings(ModuleKey::Feeds, true, []));

    expect($settings->enabledModules())->toContain(ModuleKey::Feeds, ModuleKey::RandomContent)
        ->and(Settings::defaults()->module(ModuleKey::Feeds)->enabled)->toBeFalse();
});

it('gives the notices module a threshold and a title, off by default', function (): void {
    expect(ModuleKey::Notices->enabledByDefault())->toBeFalse()
        ->and(ModuleKey::Notices->switchName())->toBe('COMB_NOTICES')
        ->and(ModuleKey::Notices->defaultOptions())->toBe(['threshold' => 1, 'title' => 'Notifications', 'empty' => 'No notifications', 'labels' => []])
        ->and(ModuleKey::Notices->isIntOption('threshold'))->toBeTrue()
        ->and(ModuleKey::Notices->isIntOption('title'))->toBeFalse()
        ->and(ModuleKey::Menu->isIntOption('threshold'))->toBeFalse()
        ->and(ModuleKey::Notices->isLabelsOption('labels'))->toBeTrue();
});

it('reads a whole-number option, and nothing else as one', function (): void {
    $settings = new ModuleSettings(ModuleKey::Notices, true, ['threshold' => 4, 'title' => 'Notifications']);

    expect($settings->int('threshold'))->toBe(4)
        ->and($settings->int('title'))->toBe(0)
        ->and($settings->int('missing'))->toBe(0);
});
