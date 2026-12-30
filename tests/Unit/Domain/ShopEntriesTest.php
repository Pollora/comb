<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Menu\ShopEntries;

function wooMenu(): array
{
    return [
        2 => ['Dashboard', 'read', 'index.php', '', 'menu-top', 'menu-dashboard', 'dashicons-dashboard'],
        4 => ['', 'read', 'separator1', '', 'wp-menu-separator'],
        5 => ['Posts', 'edit_posts', 'edit.php', '', 'menu-top', 'menu-posts', 'dashicons-admin-post'],
        26 => ['Products', 'edit_products', 'edit.php?post_type=product', '', 'menu-top', 'menu-posts-product', 'dashicons-archive'],
        55 => ['WooCommerce', 'manage_woocommerce', 'woocommerce', '', 'menu-top', 'toplevel_page_woocommerce', 'data:image/svg+xml;base64,AAAA'],
        56 => ['Payments', 'manage_woocommerce', 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM', '', 'menu-top', 'toplevel_page_admin-page-wc-settings-tab-checkout-from-PAYMENTS_MENU_ITEM', 'dashicons-money'],
        57 => ['Analytics', 'view_woocommerce_reports', 'wc-admin&path=/analytics/overview', '', 'menu-top', 'toplevel_page_wc-admin-path--analytics-overview', 'dashicons-chart-bar'],
        58 => ['Marketing', 'manage_woocommerce', 'woocommerce-marketing', '', 'menu-top', 'toplevel_page_woocommerce-marketing', 'dashicons-megaphone'],
        60 => ['Plugins', 'activate_plugins', 'plugins.php', '', 'menu-top', 'menu-plugins', 'dashicons-admin-plugins'],
    ];
}

it('finds the entries of the shop by their slug or their id, WooCommerce first and the products second', function (): void {
    expect(ShopEntries::slugs(wooMenu(), [], []))->toBe([
        'woocommerce',
        'edit.php?post_type=product',
        'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM',
        'wc-admin&path=/analytics/overview',
        'woocommerce-marketing',
    ]);
});

it('finds nothing on a site without a shop', function (): void {
    $menu = array_filter(wooMenu(), static fn (array $entry): bool => in_array($entry[2], ['index.php', 'edit.php', 'plugins.php'], true));

    expect(ShopEntries::slugs($menu, [], []))->toBe([]);
});

it('adds the slugs asked for, and keeps out the ones excluded, which win over the rule and over the inclusion', function (): void {
    expect(ShopEntries::slugs(wooMenu(), ['plugins.php'], ['woocommerce-marketing']))->toContain('plugins.php')->not()->toContain('woocommerce-marketing')
        ->and(ShopEntries::slugs(wooMenu(), ['plugins.php'], ['plugins.php']))->not()->toContain('plugins.php')
        ->and(ShopEntries::slugs(wooMenu(), ['no-such-entry'], []))->not()->toContain('no-such-entry');
});

it('never takes a separator, and tolerates entries it cannot read', function (): void {
    expect(ShopEntries::slugs([['', 'read', 'separator-woocommerce'], ['x'], [1 => 2]], ['separator-woocommerce'], []))->toBe([]);
});
