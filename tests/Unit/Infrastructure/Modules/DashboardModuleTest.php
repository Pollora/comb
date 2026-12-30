<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\Modules\DashboardModule;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Comb\Tests\Support\Wp;

/*
 * The dashboard module on the doubles of WordPress: which boxes it adds to whom, and what each one prints.
 */

/**
 * Run the registration and the `wp_dashboard_setup` callback, as the dashboard does.
 *
 * @param  array<string, mixed>  $options
 */
function dashboardWith(array $options = []): RecordingHooks
{
    $module = new DashboardModule;
    $settings = ModuleSettings::defaults($module->key())->switched(true);

    foreach ($options as $name => $value) {
        $settings = $settings->with($name, $value);
    }

    $hooks = new RecordingHooks;
    $module->register($hooks, $settings);

    $setup = $hooks->added('wp_dashboard_setup');
    assert(is_callable($setup));
    $setup();

    return $hooks;
}

/**
 * What a box prints.
 */
function widgetOutput(string $id): string
{
    foreach (Wp::$widgets as $widget) {
        if ($widget[0] === $id) {
            ob_start();
            ($widget[2])();

            return (string) ob_get_clean();
        }
    }

    throw new RuntimeException("No widget $id.");
}

/**
 * @return list<string>
 */
function widgetIds(): array
{
    return array_map(static fn (array $widget): string => $widget[0], Wp::$widgets);
}

it('adds the four boxes for a user who may do everything, the shortcuts and the content first', function (): void {
    dashboardWith();

    expect(widgetIds())->toBe(['comb_quick_actions', 'comb_updates', 'comb_server', 'comb_content']);
});

it('hides the boxes from the users who lack the capability', function (): void {
    Wp::$caps = ['edit_posts', 'read'];
    dashboardWith();

    expect(widgetIds())->toBe(['comb_quick_actions', 'comb_content']);
});

it('adds no box for an option switched off', function (): void {
    dashboardWith(['quick_actions' => false, 'updates' => false, 'server_health' => false, 'content' => false]);

    expect(Wp::$widgets)->toBe([]);
});

it('prints the shortcuts the user may use, and no other', function (): void {
    Wp::$caps = ['edit_posts', 'read'];
    dashboardWith();
    $html = widgetOutput('comb_quick_actions');

    expect($html)->toContain('New post', 'View site', 'post-new.php', 'https://example.test/')
        ->not()->toContain('Settings')->not()->toContain('Upload media')->not()->toContain('Moderate comments');
});

it('lists the updates that wait, WordPress first, then the plugins, then the themes', function (): void {
    Wp::$version = '7.1';
    Wp::$coreUpdates = [(object) ['response' => 'latest', 'current' => '7.1'], (object) ['response' => 'upgrade', 'current' => '7.2']];
    Wp::$pluginUpdates = ['a/a.php' => (object) ['Name' => 'Alpha', 'Version' => '1.0', 'update' => (object) ['new_version' => '1.1']]];
    Wp::$themeUpdates = ['twenty' => new class
    {
        public function get(string $key): string
        {
            return $key === 'Name' ? 'Twenty' : '2.0';
        }
    }];
    Wp::$themeOffers = (object) ['response' => ['twenty' => ['new_version' => '2.1']]];
    dashboardWith();
    $html = widgetOutput('comb_updates');
    $title = Wp::$widgets[1][1];

    expect($html)->toContain('WordPress', '7.1 &rarr; 7.2', 'Alpha', '1.0 &rarr; 1.1', 'Twenty', '2.0 &rarr; 2.1')
        ->and(strpos($html, 'WordPress'))->toBeLessThan((int) strpos($html, 'Alpha'))
        ->and(strpos($html, 'Alpha'))->toBeLessThan((int) strpos($html, 'Twenty'))
        ->and($title)->toContain('3');
});

it('skips the plugin and theme updates to a user who may not apply them', function (): void {
    Wp::$caps = ['update_core'];
    Wp::$pluginUpdates = ['a/a.php' => (object) ['Name' => 'Alpha', 'Version' => '1.0', 'update' => (object) ['new_version' => '1.1']]];
    dashboardWith(['quick_actions' => false, 'server_health' => false, 'content' => false]);

    expect(widgetOutput('comb_updates'))->not()->toContain('Alpha')->toContain('Everything is up to date');
});

it('reads a theme with no offer, and an offer that is not a list, as no version to go to', function (): void {
    Wp::$themeUpdates = ['twenty' => new class
    {
        public function get(string $key): string
        {
            return $key === 'Name' ? 'Twenty' : '2.0';
        }
    }];
    Wp::$themeOffers = (object) ['response' => 'broken'];
    dashboardWith(['quick_actions' => false, 'server_health' => false, 'content' => false]);

    expect(widgetOutput('comb_updates'))->toContain('Twenty', '2.0 &rarr; ');
});

it('prints the versions and the disk gauge of the server', function (): void {
    Wp::$version = '7.2';
    dashboardWith();
    $html = widgetOutput('comb_server');

    expect($html)->toContain('7.2', PHP_VERSION, 'Disk space');
});

it('counts the content types the user can edit, without the media', function (): void {
    Wp::$postTypes = ['post', 'page', 'attachment', 'secret'];
    Wp::$caps = ['edit_posts', 'edit_pages'];
    Wp::$counts = ['post' => ['publish' => '4', 'draft' => 2, 'future' => 1], 'page' => ['publish' => 'many']];
    dashboardWith();
    $html = widgetOutput('comb_content');

    expect($html)->toContain('Posts', 'Pages', '<td>4</td>', 'post_type=post')
        ->not()->toContain('Attachments');
});

it('keeps eight content types at most', function (): void {
    Wp::$postTypes = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'];
    dashboardWith();
    $html = widgetOutput('comb_content');

    expect(substr_count($html, 'post_type='))->toBe(8);
});

it('prints its style only on the dashboard', function (): void {
    $module = new DashboardModule;
    $hooks = new RecordingHooks;
    $module->register($hooks, ModuleSettings::defaults($module->key())->switched(true));
    $print = $hooks->added('admin_print_styles');
    assert(is_callable($print));
    $run = static function () use ($print): string {
        ob_start();
        $print();

        return (string) ob_get_clean();
    };

    Wp::$screen = null;
    expect($run())->toBe('');

    Wp::$screen = (object) ['id' => 'edit-post'];
    expect($run())->toBe('');

    Wp::$screen = (object) ['id' => 'dashboard'];
    expect($run())->toContain('<style id="comb-dashboard">');
});
