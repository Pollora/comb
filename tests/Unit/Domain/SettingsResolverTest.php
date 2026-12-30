<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Exception\InvalidSettingsException;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\Settings;
use Pollora\Comb\Domain\Settings\SettingsResolver;

it('runs the modules that break nothing when nothing is configured', function (): void {
    $settings = SettingsResolver::resolve([]);

    expect($settings->enabled)->toBeTrue()
        ->and($settings->enabledModules())->toBe([ModuleKey::RandomContent, ModuleKey::HeadLinks, ModuleKey::Emoji, ModuleKey::SelfPings, ModuleKey::Scheme])
        ->and($settings->module(ModuleKey::Emoji)->options)->toBe(['front' => true, 'admin' => false]);
});

it('turns modules on and off with booleans', function (): void {
    $settings = SettingsResolver::resolve(['random_content' => false, 'feeds' => true]);

    expect($settings->module(ModuleKey::RandomContent)->enabled)->toBeFalse()
        ->and($settings->module(ModuleKey::Feeds)->enabled)->toBeTrue();
});

it('reads an array of options as a module turned on, over its defaults', function (): void {
    $settings = SettingsResolver::resolve(['comments' => ['hide_ui' => false, 'keep' => ['product', 'course']]]);
    $comments = $settings->module(ModuleKey::Comments);

    expect($comments->enabled)->toBeTrue()
        ->and($comments->flag('close'))->toBeTrue()
        ->and($comments->flag('hide_ui'))->toBeFalse()
        ->and($comments->list('keep'))->toBe(['product', 'course']);
});

it('reads enabled inside an array of options', function (): void {
    $settings = SettingsResolver::resolve(['emoji' => ['enabled' => false, 'admin' => true]]);

    expect($settings->module(ModuleKey::Emoji)->enabled)->toBeFalse()
        ->and($settings->module(ModuleKey::Emoji)->flag('admin'))->toBeTrue();
});

it('switches the whole package off with enabled', function (): void {
    $settings = SettingsResolver::resolve(['enabled' => false]);

    expect($settings->enabled)->toBeFalse()
        ->and($settings->enabledModules())->toBe([]);
});

it('lets a switch win over the configuration', function (): void {
    $settings = SettingsResolver::resolve(['feeds' => false, 'comments' => ['keep' => []]], 1, ['feeds' => true, 'comments' => false, 'random_content' => false]);

    expect($settings->module(ModuleKey::Feeds)->enabled)->toBeTrue()
        ->and($settings->module(ModuleKey::Comments)->enabled)->toBeFalse()
        ->and($settings->module(ModuleKey::Comments)->list('keep'))->toBe([])
        ->and($settings->module(ModuleKey::RandomContent)->enabled)->toBeFalse();
});

it('lets the kill switch win over everything', function (): void {
    $settings = SettingsResolver::resolve(['enabled' => true], 1, ['feeds' => true], true);

    expect($settings->enabled)->toBeFalse()
        ->and($settings->enabledModules())->toBe([]);
});

it('applies the settings of the site being served over the shared ones', function (): void {
    $config = ['feeds' => true, 'sites' => [2 => ['feeds' => false, 'nice_search' => true]]];

    expect(SettingsResolver::resolve($config, 2)->module(ModuleKey::Feeds)->enabled)->toBeFalse()
        ->and(SettingsResolver::resolve($config, 2)->module(ModuleKey::NiceSearch)->enabled)->toBeTrue()
        ->and(SettingsResolver::resolve($config, 3)->module(ModuleKey::Feeds)->enabled)->toBeTrue();
});

it('refuses what it does not understand', function (array $config, string $message): void {
    expect(fn (): Settings => SettingsResolver::resolve($config, 2))
        ->toThrow(InvalidSettingsException::class, $message);
})->with([
    'unknown module' => [['random' => false], 'Unknown setting "random".'],
    'unknown option' => [['emoji' => ['frontend' => true]], 'Unknown setting "emoji.frontend".'],
    'option of a module without options' => [['feeds' => ['enabled' => true, 'atom' => false]], 'Unknown setting "feeds.atom".'],
    'enabled not a boolean' => [['enabled' => 'yes'], 'The setting "enabled" must be true or false.'],
    'module not a boolean' => [['feeds' => 1], 'The setting "feeds" must be true, false or an array of options.'],
    'flag not a boolean' => [['emoji' => ['admin' => 1]], 'The setting "emoji.admin" must be true or false.'],
    'nested enabled not a boolean' => [['emoji' => ['enabled' => 'no']], 'The setting "emoji.enabled" must be true or false.'],
    'list not a list' => [['comments' => ['keep' => 'product']], 'The setting "comments.keep" must be a list of strings.'],
    'list with keys' => [['comments' => ['keep' => ['a' => 'product']]], 'The setting "comments.keep" must be a list of strings.'],
    'list with an empty string' => [['comments' => ['keep' => ['']]], 'The setting "comments.keep" must be a list of strings.'],
    'list with a number' => [['comments' => ['keep' => [3]]], 'The setting "comments.keep" must be a list of strings.'],
    'sites not an array' => [['sites' => true], 'The setting "sites" must be an array of settings keyed by site ID.'],
    'site not an array' => [['sites' => [2 => false]], 'The setting "sites.2" must be an array.'],
    'sites inside a site' => [['sites' => [2 => ['sites' => []]]], 'Unknown setting "sites.2.sites".'],
]);

it('refuses a switch for an unknown module', function (): void {
    expect(fn (): Settings => SettingsResolver::resolve([], 1, ['random' => true]))
        ->toThrow(InvalidSettingsException::class, 'Unknown setting "random".');
});

it('reads the groups of the menu, and refuses what is not a group', function (): void {
    $groups = ['Content' => ['edit.php', 'upload.php'], 'Admin' => ['users.php']];

    expect(SettingsResolver::resolve(['menu' => ['groups' => $groups]])->module(ModuleKey::Menu)->groups('groups'))->toBe($groups)
        ->and(SettingsResolver::resolve([])->module(ModuleKey::Menu)->groups('groups'))->toBe([])
        ->and(fn () => SettingsResolver::resolve(['menu' => ['groups' => ['edit.php', 'upload.php']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['groups' => ['Content' => 'edit.php']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['groups' => ['Content' => ['edit.php', '']]]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['groups' => 'edit.php']]))->toThrow(InvalidSettingsException::class);
});

it('reads the content options and the labels of the menu, and refuses what is not valid', function (): void {
    $menu = SettingsResolver::resolve(['menu' => ['content_label' => 'Contenus', 'content_exclude' => ['product'], 'labels' => ['Contenus' => ['en_US' => 'Content']]]])->module(ModuleKey::Menu);

    expect($menu->string('content_label'))->toBe('Contenus')
        ->and($menu->list('content_exclude'))->toBe(['product'])
        ->and($menu->labels('labels'))->toBe(['Contenus' => ['en_US' => 'Content']])
        ->and($menu->flag('content'))->toBeTrue()
        ->and(fn () => SettingsResolver::resolve(['menu' => ['content_label' => '']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['content_label' => ['fr' => 'Contenus']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['labels' => ['Contenus' => 'Content']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['labels' => ['Contenus' => ['fr_FR' => '']]]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['content' => 'yes']]))->toThrow(InvalidSettingsException::class);
});

it('reads the hide, order and rename options of the menu, and refuses what is not valid', function (): void {
    $menu = SettingsResolver::resolve(['menu' => ['hide' => ['tools.php', 'options-general.php>options-discussion.php'], 'order' => ['edit.php?post_type=page'], 'rename' => ['edit-comments.php' => 'Feedback']]])->module(ModuleKey::Menu);

    expect($menu->list('hide'))->toBe(['tools.php', 'options-general.php>options-discussion.php'])
        ->and($menu->list('order'))->toBe(['edit.php?post_type=page'])
        ->and($menu->map('rename'))->toBe(['edit-comments.php' => 'Feedback'])
        ->and(SettingsResolver::resolve([])->module(ModuleKey::Menu)->map('rename'))->toBe([])
        ->and(fn () => SettingsResolver::resolve(['menu' => ['hide' => 'tools.php']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['order' => ['edit.php', '']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['rename' => ['Feedback']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['rename' => ['edit-comments.php' => '']]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['rename' => ['edit-comments.php' => ['fr' => 'Retours']]]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['menu' => ['rename' => 'Feedback']]))->toThrow(InvalidSettingsException::class);
});

it('reads the threshold and the title of the notices, and refuses what is not valid', function (): void {
    $notices = SettingsResolver::resolve(['notices' => ['threshold' => 0, 'title' => 'Alerts', 'labels' => ['Alerts' => ['fr' => 'Alertes']]]])->module(ModuleKey::Notices);

    expect($notices->int('threshold'))->toBe(0)
        ->and($notices->string('title'))->toBe('Alerts')
        ->and($notices->labels('labels'))->toBe(['Alerts' => ['fr' => 'Alertes']])
        ->and(SettingsResolver::resolve(['notices' => true])->module(ModuleKey::Notices)->int('threshold'))->toBe(1)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['threshold' => -1]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['threshold' => '2']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['threshold' => true]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['threshold' => 1.5]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['title' => '']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['notices' => ['unknown' => 1]]))->toThrow(InvalidSettingsException::class);
});

it('reads the choice of the lists density, and refuses a value it does not offer', function (): void {
    expect(SettingsResolver::resolve([])->module(ModuleKey::Lists)->choice('density'))->toBe('comfortable')
        ->and(SettingsResolver::resolve(['lists' => ['density' => 'compact']])->module(ModuleKey::Lists)->choice('density'))->toBe('compact')
        ->and(SettingsResolver::resolve(['lists' => ['sticky_save' => false]])->module(ModuleKey::Lists)->flag('sticky_save'))->toBeFalse()
        ->and(SettingsResolver::resolve([])->module(ModuleKey::Lists)->enabled)->toBeFalse()
        ->and(fn () => SettingsResolver::resolve(['lists' => ['density' => 'tight']]))
        ->toThrow(InvalidSettingsException::class, 'The setting "lists.density" must be one of comfortable, compact.')
        ->and(fn () => SettingsResolver::resolve(['lists' => ['density' => true]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['lists' => ['sticky_save' => 'yes']]))->toThrow(InvalidSettingsException::class);
});

it('reads the options of the screen module, and refuses what is not a whole number or a list', function (): void {
    $screen = SettingsResolver::resolve(['screen' => ['per_page' => 0, 'hidden_columns' => ['author', 'tags']]])->module(ModuleKey::Screen);

    expect($screen->int('per_page'))->toBe(0)
        ->and($screen->list('hidden_columns'))->toBe(['author', 'tags'])
        ->and($screen->list('hidden_meta_boxes'))->toBe([])
        ->and(SettingsResolver::resolve(['screen' => true])->module(ModuleKey::Screen)->int('per_page'))->toBe(50)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['per_page' => -1]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['per_page' => '50']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['per_page' => 2.5]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['per_page' => true]]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['hidden_columns' => 'author']]))->toThrow(InvalidSettingsException::class)
        ->and(fn () => SettingsResolver::resolve(['screen' => ['hidden_meta_boxes' => [1]]]))->toThrow(InvalidSettingsException::class);
});

it('reads the shop mode of the menu, and refuses a value it does not offer', function (): void {
    expect(SettingsResolver::resolve([])->module(ModuleKey::Menu)->choice('shop'))->toBe('off')
        ->and(SettingsResolver::resolve(['menu' => ['shop' => 'immersive', 'shop_label' => 'Store']])->module(ModuleKey::Menu)->choice('shop'))->toBe('immersive')
        ->and(SettingsResolver::resolve(['menu' => ['shop' => 'group', 'shop_exclude' => ['woocommerce-marketing']]])->module(ModuleKey::Menu)->list('shop_exclude'))->toBe(['woocommerce-marketing'])
        ->and(fn () => SettingsResolver::resolve(['menu' => ['shop' => 'sidebar']]))
        ->toThrow(InvalidSettingsException::class, 'The setting "menu.shop" must be one of off, group, immersive.')
        ->and(fn () => SettingsResolver::resolve(['menu' => ['shop' => true]]))->toThrow(InvalidSettingsException::class);
});
