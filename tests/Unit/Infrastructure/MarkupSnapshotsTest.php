<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Dashboard\Meter;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\DashboardWidgets;
use Pollora\Comb\Infrastructure\WordPress\Modules\PolishModule;
use Pollora\Comb\Infrastructure\WordPress\SidebarChrome;

/*
 * The styles and the markup the package prints are built from strings: a rule dropped or a character changed in one of
 * them breaks the admin without breaking a line of PHP. These tests pin each output as a whole, so that such a change
 * shows up as a difference to read. When a change of the output is wanted, run Pest with --update-snapshots and read the
 * diff of the files in tests/.pest/snapshots.
 */

/**
 * The styles of the polish module with the given options on and every other option off.
 *
 * @param  array<string, mixed>  $options
 */
function polishCss(array $options): string
{
    $off = ['cards' => false, 'primary_actions' => false, 'screen_links' => false, 'table_rows' => false, 'content_panel' => false, 'filter_tabs' => false, 'status_pills' => false, 'menu_width' => 0, 'folded_width' => 0];

    return PolishModule::css(new ModuleSettings(ModuleKey::Polish, true, [...$off, ...$options]));
}

it('prints each part of the polish styles as it is', function (string $part, array $options): void {
    expect(polishCss($options))->toMatchSnapshot();
})->with([
    'cards' => ['cards', ['cards' => true]],
    'primary actions' => ['primary_actions', ['primary_actions' => true]],
    'screen links' => ['screen_links', ['screen_links' => true]],
    'table rows' => ['table_rows', ['table_rows' => true]],
    'content panel' => ['content_panel', ['content_panel' => true]],
    'filter tabs' => ['filter_tabs', ['filter_tabs' => true]],
    'status pills' => ['status_pills', ['status_pills' => true]],
    'menu width' => ['menu_width', ['menu_width' => 260]],
    'folded width' => ['folded_width', ['folded_width' => 72]],
    'menu and folded width' => ['both_widths', ['menu_width' => 280, 'folded_width' => 64]],
]);

it('prints the polish styles of the default options as they are', function (): void {
    expect(PolishModule::css(ModuleSettings::defaults(ModuleKey::Polish)->switched(true)))->toMatchSnapshot();
});

it('prints the markup, the script and the styles of the sidebar header as they are', function (Closure $output): void {
    expect($output())->toMatchSnapshot();
})->with([
    'styles' => [fn (): string => SidebarChrome::css()],
    'styles with the colour of the bar' => [fn (): string => SidebarChrome::css('#1d142a')],
    'site, without an icon' => [fn (): string => SidebarChrome::headTitle('Site <One>', null)],
    'site, with an icon' => [fn (): string => SidebarChrome::headTitle('Site', 'https://example.test/a.png?x=1&y=2')],
    'fold button' => [fn (): string => SidebarChrome::foldTitle('Fold <menu>')],
    'fold script' => [fn (): string => SidebarChrome::script()],
    'user card with actions' => [fn (): string => SidebarChrome::userCard('Ada <L>', 'Editor', '<img src="a.png">', 'https://example.test/profile', [['label' => 'Profile <b>', 'url' => 'https://example.test/?a=1&b=2', 'icon' => 'profile'], ['label' => 'Log out', 'url' => '/out', 'icon' => 'logout'], ['label' => 'Other', 'url' => '/o', 'icon' => '']])],
    'user card without role or actions' => [fn (): string => SidebarChrome::userCard('Ada', '', '', '/p', [])],
]);

it('takes the colour of the bar only when it is a hex colour, and the first letter of the name in capitals', function (): void {
    expect(SidebarChrome::css('not a colour'))->toBe(SidebarChrome::css())
        ->and(SidebarChrome::css('#1d142a'))->toContain('#1d142a')
        ->and(SidebarChrome::headTitle('élan', ''))->toContain('>É<');
});

it('keeps the actions of the account that have a text and an address, and no other', function (): void {
    expect(SidebarChrome::actions('x'))->toBe([])
        ->and(SidebarChrome::actions([['label' => 'A', 'url' => '/a', 'icon' => 'profile'], ['label' => 'B', 'url' => '/b'], ['label' => '', 'url' => '/c'], ['label' => 'D', 'url' => ''], ['label' => 'E'], ['url' => '/f'], 'x', ['label' => 5, 'url' => '/g']]))
        ->toBe([['label' => 'A', 'url' => '/a', 'icon' => 'profile'], ['label' => 'B', 'url' => '/b', 'icon' => '']]);
});

it('prints the styles of the dashboard for each pair of options', function (bool $widgets, bool $native): void {
    expect(DashboardWidgets::css($widgets, $native))->toMatchSnapshot();
})->with([
    'widgets and native' => [true, true],
    'widgets only' => [true, false],
    'native only' => [false, true],
]);

it('prints nothing for the dashboard when both options are off', function (): void {
    expect(DashboardWidgets::css(false, false))->toBe('');
});

/**
 * @return array{check: string, all: string, checkUrl: string, allUrl: string, none: string}
 */
function dashboardTexts(): array
{
    return ['check' => 'Check', 'all' => 'All <updates>', 'checkUrl' => '/c?a=1&b=2', 'allUrl' => '/u', 'none' => 'None'];
}

/**
 * @return list<array{name: string, from: string, to: string, icon: string}>
 */
function dashboardItems(): array
{
    return [['name' => 'A & B', 'from' => '1', 'to' => '2', 'icon' => 'wordpress'], ['name' => 'C', 'from' => '3', 'to' => '4', 'icon' => 'admin-plugins']];
}

it('prints the widgets of the dashboard as they are', function (Closure $output): void {
    expect($output())->toMatchSnapshot();
})->with([
    'tiles' => [fn (): string => DashboardWidgets::tiles([['label' => 'A <b>', 'url' => '/a?x=1&y=2', 'icon' => 'edit'], ['label' => 'B', 'url' => '/b', 'icon' => 'admin-page']])],
    'updates' => [fn (): string => DashboardWidgets::updates(dashboardItems(), 5, dashboardTexts())],
    'updates, one shown' => [fn (): string => DashboardWidgets::updates(dashboardItems(), 1, dashboardTexts())],
    'no update' => [fn (): string => DashboardWidgets::updates([], 5, dashboardTexts())],
    'server with gauges' => [fn (): string => DashboardWidgets::server([['label' => 'PHP', 'value' => '8.3'], ['label' => 'WordPress', 'value' => '7.2']], [['label' => 'Memory', 'meter' => new Meter(32, 100)], ['label' => 'Disk', 'meter' => new Meter(75, 100)], ['label' => 'Full', 'meter' => new Meter(95, 100)]])],
    'server without gauges' => [fn (): string => DashboardWidgets::server([['label' => 'PHP', 'value' => '8.3']], [])],
    'content' => [fn (): string => DashboardWidgets::content([['label' => 'Posts <p>', 'url' => '/p?a=1&b=2', 'published' => 3, 'draft' => 1, 'future' => 0], ['label' => 'Pages', 'url' => '/pg', 'published' => 0, 'draft' => 0, 'future' => 2]], ['published' => 'Published', 'draft' => 'Drafts', 'future' => 'Scheduled'])],
    'badge' => [fn (): string => DashboardWidgets::badge(3)],
    'warning badge' => [fn (): string => DashboardWidgets::badge(3, 'warn')],
]);

it('shows at least one update, an empty list of tiles and no badge for a count below one', function (): void {
    $texts = ['check' => 'Check', 'all' => 'All', 'checkUrl' => '/c', 'allUrl' => '/u', 'none' => 'None'];
    $items = [['name' => 'A', 'from' => '1', 'to' => '2', 'icon' => 'wordpress'], ['name' => 'C', 'from' => '3', 'to' => '4', 'icon' => 'admin-plugins']];

    expect(DashboardWidgets::updates($items, 0, $texts))->toBe(DashboardWidgets::updates($items, 1, $texts))
        ->and(DashboardWidgets::tiles([]))->toBe('<div class="comb-tiles"></div>')
        ->and(DashboardWidgets::badge(-1, 'warn'))->toBe('')
        ->and(DashboardWidgets::badge(0))->toBe('');
});
