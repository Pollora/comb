<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\Modules\DashboardModule;
use Pollora\Comb\Tests\Support\DashboardDouble;
use Pollora\Comb\Tests\Support\RecordingHooks;

require_once dirname(__DIR__, 3).'/Support/dashboard.php';

beforeEach(function (): void {
    DashboardDouble::reset();
});

/**
 * The module registered with the given options over the defaults, and the widgets its setup hook adds.
 *
 * @param  array<string, mixed>  $options
 * @return array{hooks: RecordingHooks, widgets: array<string, array{id: string, title: string, callback: callable, context: string, priority: string}>}
 */
function dashboardSetup(array $options = []): array
{
    $hooks = new RecordingHooks;
    (new DashboardModule)->register($hooks, new ModuleSettings(ModuleKey::Dashboard, true, [...ModuleKey::Dashboard->defaultOptions(), ...$options]));

    $setup = $hooks->added('wp_dashboard_setup');
    assert(is_callable($setup));
    $setup();

    $widgets = [];

    foreach (DashboardDouble::$widgets as $widget) {
        $widgets[$widget['id']] = $widget;
    }

    return ['hooks' => $hooks, 'widgets' => $widgets];
}

function widgetOutput(array $widget): string
{
    ob_start();
    ($widget['callback'])();

    return (string) ob_get_clean();
}

it('is the dashboard module, always supported', function (): void {
    $module = new DashboardModule;

    expect($module->key())->toBe(ModuleKey::Dashboard)->and($module->isSupported())->toBeTrue();
});

it('adds the four widgets, in the contexts and with the priorities it wants', function (): void {
    DashboardDouble::$caps = ['update_core', 'manage_options'];

    $widgets = dashboardSetup()['widgets'];

    expect(array_keys($widgets))->toBe(['comb_quick_actions', 'comb_updates', 'comb_server', 'comb_content'])
        ->and($widgets['comb_quick_actions']['context'])->toBe('normal')
        ->and($widgets['comb_quick_actions']['priority'])->toBe('high')
        ->and($widgets['comb_updates']['context'])->toBe('side')
        ->and($widgets['comb_server']['context'])->toBe('side')
        ->and($widgets['comb_content']['context'])->toBe('normal');
});

it('leaves out the widgets that are off and the ones the user may not see', function (): void {
    $none = dashboardSetup(['quick_actions' => false, 'content' => false])['widgets'];

    expect($none)->toBe([]);
});

it('shows each shortcut only to the users who may use it', function (): void {
    DashboardDouble::$caps = ['edit_posts', 'read'];

    $html = widgetOutput(dashboardSetup()['widgets']['comb_quick_actions']);

    expect($html)->toContain('post-new.php', 'https://example.test/')
        ->and($html)->not()->toContain('options-general.php')
        ->and($html)->not()->toContain('upload');
});

it('lists the updates that wait: WordPress, the plugins and the themes, with the versions they go from and to', function (): void {
    DashboardDouble::$caps = ['update_core', 'update_plugins', 'update_themes'];
    DashboardDouble::$core = [(object) ['response' => 'upgrade', 'current' => '7.3']];
    DashboardDouble::$plugins = ['a/a.php' => (object) ['Name' => 'Alpha', 'Version' => '1.0', 'update' => (object) ['new_version' => '1.1']]];
    DashboardDouble::$transient = (object) ['response' => ['twenty' => ['new_version' => '2.0']]];
    DashboardDouble::$themes = ['twenty' => new class
    {
        public function get(string $key): string
        {
            return $key === 'Name' ? 'Twenty' : '1.0';
        }
    }];

    $widgets = dashboardSetup()['widgets'];
    $html = widgetOutput($widgets['comb_updates']);

    expect($widgets['comb_updates']['title'])->toContain('3')
        ->and($html)->toContain('WordPress', '7.2', '7.3', 'Alpha', '1.1', 'Twenty', '2.0', 'update-core.php');
});

it('says everything is up to date when nothing waits, and skips the core offers that are not upgrades', function (): void {
    DashboardDouble::$caps = ['update_core', 'update_plugins', 'update_themes'];
    DashboardDouble::$core = [(object) ['response' => 'latest', 'current' => '7.2']];

    $html = widgetOutput(dashboardSetup()['widgets']['comb_updates']);

    expect($html)->toContain('Everything is up to date');
});

it('does not list the plugin and theme updates to a user who may not update them', function (): void {
    DashboardDouble::$caps = ['update_core'];
    DashboardDouble::$plugins = ['a/a.php' => (object) ['Name' => 'Alpha', 'Version' => '1.0', 'update' => (object) ['new_version' => '1.1']]];

    $html = widgetOutput(dashboardSetup()['widgets']['comb_updates']);

    expect($html)->not()->toContain('Alpha');
});

it('shows the versions and the gauges of the server, the memory only when PHP sets a limit', function (): void {
    DashboardDouble::$caps = ['manage_options'];
    DashboardDouble::$limit = 256 * 1024 * 1024;

    $withLimit = widgetOutput(dashboardSetup()['widgets']['comb_server']);

    DashboardDouble::reset();
    DashboardDouble::$caps = ['manage_options'];

    $noLimit = widgetOutput(dashboardSetup()['widgets']['comb_server']);

    expect($withLimit)->toContain('7.2', PHP_VERSION, 'Memory')
        ->and($noLimit)->toContain(PHP_VERSION)->and($noLimit)->not()->toContain('Memory');
});

it('counts the entries of the content types the user can edit, leaving media out and keeping eight at most', function (): void {
    DashboardDouble::$caps = ['edit_posts'];
    $type = static fn (string $name, string $cap, string $label): object => (object) ['name' => $name, 'cap' => (object) ['edit_posts' => $cap], 'labels' => (object) ['name' => $label]];
    DashboardDouble::$types = [
        $type('post', 'edit_posts', 'Posts'),
        $type('attachment', 'edit_posts', 'Media'),
        $type('secret', 'edit_secrets', 'Secrets'),
    ];
    DashboardDouble::$counts = ['post' => (object) ['publish' => '12', 'draft' => 3, 'future' => 'x']];

    $html = widgetOutput(dashboardSetup()['widgets']['comb_content']);

    expect($html)->toContain('Posts', '12', 'edit.php?post_type=post')
        ->and($html)->not()->toContain('Media')->and($html)->not()->toContain('Secrets');

    DashboardDouble::$types = array_map(static fn (int $i): object => $type('t'.$i, 'edit_posts', 'Type '.$i), range(1, 10));
    $many = widgetOutput(dashboardSetup()['widgets']['comb_content']);

    expect(substr_count($many, 'Type '))->toBe(8);
});

it('prints its styles on the dashboard only, and only the parts that are on', function (): void {
    $hooks = dashboardSetup()['hooks'];
    $print = $hooks->added('admin_print_styles');
    assert(is_callable($print));

    $output = static function () use ($print): string {
        ob_start();
        $print();

        return (string) ob_get_clean();
    };

    DashboardDouble::$screen = null;
    $none = $output();

    DashboardDouble::$screen = (object) ['id' => 'edit-post'];
    $elsewhere = $output();

    DashboardDouble::$screen = (object) ['id' => 'dashboard'];
    $dashboard = $output();

    expect($none)->toBe('')->and($elsewhere)->toBe('')->and($dashboard)->toContain('<style id="comb-dashboard">');
});
