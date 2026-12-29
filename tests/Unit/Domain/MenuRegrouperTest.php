<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Menu\MenuRegrouper;

function sampleMenu(): array
{
    return [
        2 => ['Dashboard', 'read', 'index.php', '', 'menu-top', 'menu-dashboard', 'dashicons-dashboard'],
        4 => ['', 'read', 'separator1', '', 'wp-menu-separator'],
        5 => ['Posts', 'edit_posts', 'edit.php', '', 'menu-top', 'menu-posts', 'dashicons-admin-post'],
        10 => ['Media', 'upload_files', 'upload.php', '', 'menu-top', 'menu-media', 'dashicons-admin-media'],
        20 => ['Pages', 'edit_pages', 'edit.php?post_type=page', '', 'menu-top', 'menu-pages', 'dashicons-admin-page'],
        26 => ['Shop', 'manage_options', 'shop', '', 'menu-top', 'toplevel_page_shop', 'dashicons-cart'],
        60 => ['Plugins', 'activate_plugins', 'plugins.php', '', 'menu-top', 'menu-plugins', 'dashicons-admin-plugins'],
    ];
}

function sampleSubmenu(): array
{
    return [
        'edit.php' => [
            5 => ['All Posts', 'edit_posts', 'edit.php'],
            10 => ['Add New', 'edit_posts', 'post-new.php'],
            15 => ['Categories', 'manage_categories', 'edit-tags.php?taxonomy=category'],
        ],
        'edit.php?post_type=page' => [
            5 => ['All Pages', 'edit_pages', 'edit.php?post_type=page'],
            10 => ['Add New', 'edit_pages', 'post-new.php?post_type=page'],
        ],
        'shop' => [
            0 => ['Orders', 'manage_options', 'shop'],
            1 => ['Settings', 'manage_options', 'shop-settings'],
        ],
        'plugins.php' => [5 => ['Installed Plugins', 'activate_plugins', 'plugins.php']],
    ];
}

function sampleAddress(string $parent, string $slug): string
{
    return $parent === 'shop' || $slug === 'shop' ? 'admin.php?page='.$slug : $slug;
}

it('gathers entries into a group placed where its first entry was', function (): void {
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), ['Content' => ['edit.php?post_type=page', 'edit.php', 'upload.php']], sampleAddress(...));

    expect(array_keys($result->menu))->toBe([2, 4, 5, 26, 60])
        ->and($result->menu[5][0])->toBe('Content')
        ->and($result->menu[5][2])->toBe('comb-group-content')
        ->and($result->menu[5][4])->toBe('menu-top comb-group')
        ->and($result->menu[5][6])->toBe('dashicons-admin-page')
        ->and($result->groupOf)->toBe(['edit.php?post_type=page' => 'comb-group-content', 'edit.php' => 'comb-group-content', 'upload.php' => 'comb-group-content']);
});

it('lists each entry as a heading, then its other screens, dropping the one the heading stands for', function (): void {
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), ['Content' => ['edit.php', 'edit.php?post_type=page', 'upload.php']], sampleAddress(...));
    $rows = $result->submenu['comb-group-content'];

    expect(array_map(static fn (array $row): string => strip_tags($row[0]).'|'.$row[2].'|'.$row[4], $rows))->toBe([
        'Posts|edit.php|comb-entry',
        'Add New|post-new.php|comb-child',
        'Categories|edit-tags.php?taxonomy=category|comb-child',
        'Pages|edit.php?post_type=page|comb-entry',
        'Add New|post-new.php?post_type=page|comb-child',
        'Media|upload.php|comb-entry',
    ]);
});

it('puts a small icon before the heading of an entry, from its Dashicon or inline SVG, and none otherwise', function (): void {
    $svg = 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=';
    $menu = sampleMenu();
    $menu[10][6] = $svg;
    $menu[20][6] = 'https://example.test/icon.png';
    $rows = MenuRegrouper::regroup($menu, sampleSubmenu(), ['Content' => ['edit.php', 'edit.php?post_type=page', 'upload.php']], sampleAddress(...))->submenu['comb-group-content'];
    $headings = array_values(array_filter($rows, static fn (array $row): bool => $row[4] === 'comb-entry'));

    expect($headings[0][0])->toBe('<span class="comb-icon dashicons-before dashicons-admin-post" aria-hidden="true"></span>Posts')
        ->and($headings[0][3])->toBe('Posts')
        ->and($headings[1][0])->toBe('Pages')
        ->and($headings[2][0])->toBe('<span class="comb-icon comb-mask" style="--comb-icon:url('.$svg.')" aria-hidden="true"></span>Media');
});

it('drops the submenus of the gathered entries, which WordPress would look the current screen up in again', function (): void {
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), ['Content' => ['edit.php', 'edit.php?post_type=page', 'upload.php']], sampleAddress(...));

    expect(array_keys($result->submenu))->not->toContain('edit.php', 'edit.php?post_type=page', 'upload.php')
        ->and(array_keys($result->submenu))->toContain('comb-group-content');
});

it('stores the address of a plugin page, worked out from its original parent', function (): void {
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), ['Shop and posts' => ['shop', 'edit.php']], sampleAddress(...));
    $rows = $result->submenu['comb-group-shop-and-posts'];

    expect($rows[0][2])->toBe('admin.php?page=shop')
        ->and($rows[1][2])->toBe('admin.php?page=shop-settings')
        ->and($result->rowOf["shop\nshop-settings"])->toBe('admin.php?page=shop-settings')
        ->and($result->rowOf["shop\nshop"])->toBe('admin.php?page=shop')
        ->and($result->rowOf["edit.php\nedit.php"])->toBe('edit.php');
});

it('keeps the capability of the screen each row leads to', function (): void {
    $rows = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), ['Content' => ['edit.php', 'upload.php']], sampleAddress(...))->submenu['comb-group-content'];

    expect($rows[0][1])->toBe('edit_posts')
        ->and($rows[2][1])->toBe('manage_categories')
        ->and($rows[3][1])->toBe('upload_files');
});

it('leaves the menu alone when a group would hold fewer than two entries', function (): void {
    $groups = ['One' => ['edit.php', 'missing.php'], 'None' => ['nothing.php'], 'Sep' => ['separator1', 'upload.php']];
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), $groups, sampleAddress(...));

    expect($result->menu)->toBe(sampleMenu())
        ->and($result->submenu)->toBe(sampleSubmenu())
        ->and($result->groupOf)->toBe([]);
});

it('gives an entry to the first group that names it, and each group its own slug', function (): void {
    $groups = ['A b' => ['edit.php', 'upload.php'], 'A-b' => ['edit.php', 'plugins.php', 'shop']];
    $result = MenuRegrouper::regroup(sampleMenu(), sampleSubmenu(), $groups, sampleAddress(...));

    expect($result->groupOf['edit.php'])->toBe('comb-group-a-b')
        ->and($result->groupOf['plugins.php'])->toBe('comb-group-a-b-2')
        ->and(array_keys($result->submenu))->toContain('comb-group-a-b', 'comb-group-a-b-2');
});

it('shows only the entries of a section under a way back to the dashboard, each with its own submenu', function (): void {
    $result = MenuRegrouper::immerse(sampleMenu(), sampleSubmenu(), ['shop', 'edit.php'], 'Back to the dashboard');

    expect(array_map(static fn (array $entry): string => $entry[2], $result->menu))->toBe(['index.php', 'separator-comb', 'edit.php', 'shop'])
        ->and($result->menu[0][0])->toBe('Back to the dashboard')
        ->and($result->menu[0][4])->toBe('menu-top comb-back')
        ->and($result->menu[0][5])->toBe('comb-back')
        ->and($result->menu[1][4])->toBe('wp-menu-separator')
        ->and(array_keys($result->submenu))->toBe(['edit.php', 'shop'])
        ->and($result->submenu['shop'])->toBe(sampleSubmenu()['shop'])
        ->and($result->groupOf)->toBe([])
        ->and($result->rowOf)->toBe([]);
});

it('leaves the menu alone when the section has no entry', function (): void {
    $result = MenuRegrouper::immerse(sampleMenu(), sampleSubmenu(), ['no-such-entry'], 'Back');

    expect($result->menu)->toBe(sampleMenu())->and($result->submenu)->toBe(sampleSubmenu());
});
