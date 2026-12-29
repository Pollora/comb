<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Menu\MenuOrder;
use Pollora\Comb\Domain\Menu\MenuRegrouper;
use Pollora\Comb\Domain\Menu\MenuTarget;
use Pollora\Comb\Domain\Menu\MenuTitles;

$default = ['index.php', 'separator1', 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php', 'separator2', 'themes.php', 'plugins.php', 'separator-last'];

it('puts the named entries first, then the others in the order they had', function () use ($default): void {
    expect(MenuOrder::arrange($default, ['plugins.php', 'edit.php?post_type=page']))->toBe(['plugins.php', 'separator-last', 'edit.php?post_type=page', 'index.php', 'separator1', 'edit.php', 'upload.php', 'edit-comments.php', 'separator2', 'themes.php']);
});

it('ignores a slug that is not in the menu or named twice, and keeps the menu when nothing is named', function () use ($default): void {
    expect(MenuOrder::arrange(['a', 'b', 'c'], ['zzz', 'c', 'c']))->toBe(['c', 'a', 'b'])
        ->and(MenuOrder::arrange(['a', 'separator1', 'b'], []))->toBe(['a', 'separator1', 'b'])
        ->and(MenuOrder::arrange($default, ['index.php']))->toBe(['index.php', 'separator1', 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php', 'separator2', 'themes.php', 'plugins.php']);
});

it('moves a separator with the entry before it, and never leaves two in a row, one first or one last', function (): void {
    $menu = ['index.php', 'separator1', 'edit.php', 'edit-comments.php', 'separator2', 'themes.php', 'separator3', 'users.php'];

    expect(MenuOrder::arrange($menu, ['edit-comments.php']))->toBe(['edit-comments.php', 'separator2', 'index.php', 'separator1', 'edit.php', 'themes.php', 'separator3', 'users.php'])
        ->and(MenuOrder::arrange($menu, ['users.php', 'themes.php']))->toBe(['users.php', 'themes.php', 'separator3', 'index.php', 'separator1', 'edit.php', 'edit-comments.php'])
        ->and(MenuOrder::arrange(['separator0', 'a', 'b', 'separator1', 'separator2', 'c'], ['b']))->toBe(['b', 'separator1', 'a', 'c']);
});

it('places a separator that is named like any entry', function (): void {
    expect(MenuOrder::arrange(['a', 'separator1', 'b', 'c'], ['b', 'separator1', 'c']))->toBe(['b', 'separator1', 'c', 'a']);
});

it('reads a target as an entry or as a screen under an entry', function (): void {
    $entry = MenuTarget::parse('tools.php');
    $screen = MenuTarget::parse('options-general.php>options-discussion.php');

    expect([$entry->parent, $entry->child])->toBe(['tools.php', null])
        ->and([$screen->parent, $screen->child])->toBe(['options-general.php', 'options-discussion.php'])
        ->and(MenuTarget::parse('edit.php?post_type=page>post-new.php?post_type=page')->child)->toBe('post-new.php?post_type=page')
        ->and(MenuTarget::parse('tools.php>')->child)->toBeNull();
});

it('replaces the words of a title and keeps its markup', function (): void {
    $counter = ' <span class="update-plugins count-3"><span class="plugin-count">3</span></span>';

    expect(MenuTitles::rename('Comments', 'Feedback'))->toBe('Feedback')
        ->and(MenuTitles::rename('Plugins'.$counter, 'Extensions'))->toBe('Extensions'.$counter)
        ->and(MenuTitles::rename('Comments <span class="awaiting-mod"><span class="pending-count">2</span><span class="screen-reader-text">2 in moderation</span></span>', 'Feedback'))->toContain('Feedback <span class="awaiting-mod"><span class="pending-count">2</span>')
        ->and(MenuTitles::rename('<img src="x.png"> Shop', 'Store'))->toBe('<img src="x.png"> Store')
        ->and(MenuTitles::rename('Q & A', 'Ask <us>'))->toBe('Ask &lt;us&gt;')
        ->and(MenuTitles::rename('<span class="icon"></span>', 'Store'))->toBe('<span class="icon"></span>');
});

it('renames entries and screens, and leaves the others', function (): void {
    $menu = [5 => ['Posts', 'read', 'edit.php'], 25 => ['Comments <span>1</span>', 'read', 'edit-comments.php']];
    $submenu = ['edit.php' => [5 => ['All Posts', 'read', 'edit.php'], 10 => ['Add New', 'read', 'post-new.php']]];

    [$menu, $submenu] = MenuTitles::apply($menu, $submenu, ['edit-comments.php' => 'Feedback', 'edit.php>post-new.php' => 'Write', 'nowhere.php' => 'X', 'nowhere.php>x' => 'Y']);

    expect($menu[25][0])->toBe('Feedback <span>1</span>')
        ->and($menu[5][0])->toBe('Posts')
        ->and($submenu['edit.php'][10][0])->toBe('Write')
        ->and($submenu['edit.php'][5][0])->toBe('All Posts')
        ->and($submenu)->not()->toHaveKey('nowhere.php');
});

it('gathers what is left when a slug was hidden, and makes no group of a single entry', function (): void {
    $menu = [
        5 => ['Posts', 'read', 'edit.php', '', 'menu-top', 'menu-posts', 'dashicons-admin-post'],
        10 => ['Media', 'read', 'upload.php', '', 'menu-top', 'menu-media', 'dashicons-admin-media'],
        20 => ['Pages', 'read', 'edit.php?post_type=page', '', 'menu-top', 'menu-pages', 'dashicons-admin-page'],
    ];
    $address = static fn (string $parent, string $slug): string => $slug;

    // `upload.php` was taken off the menu, `groups` still names it: it is ignored.
    $hidden = array_diff_key($menu, [10 => true]);
    $result = MenuRegrouper::regroup($hidden, [], ['Content' => ['edit.php', 'upload.php', 'edit.php?post_type=page']], $address);
    $single = MenuRegrouper::regroup(array_diff_key($menu, [10 => true, 20 => true]), [], ['Content' => ['edit.php', 'upload.php', 'edit.php?post_type=page']], $address);

    expect(array_keys($result->groupOf))->toBe(['edit.php', 'edit.php?post_type=page'])
        ->and(array_column($result->menu, 2))->toBe(['comb-group-content'])
        ->and($single->groupOf)->toBe([])
        ->and(array_column($single->menu, 2))->toBe(['edit.php']);
});
