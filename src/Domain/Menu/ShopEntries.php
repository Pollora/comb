<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * The entries of the side menu that belong to the shop: the ones WooCommerce and its extensions add.
 *
 * An entry is recognised by its slug or by the id WordPress gives it (`toplevel_page_woocommerce`,
 * `toplevel_page_wc-admin-path--analytics-overview`, `menu-posts-product`), so a slug a version of WooCommerce changes
 * does not matter as long as its name still says what it is. `include` adds slugs the rule does not know,
 * `exclude` keeps slugs out.
 */
final class ShopEntries
{
    private const string PATTERN = '/woocommerce|wc-admin|wc-settings|wc-status|wc-reports|wc-orders|post_type=product|post_type=shop_/i';

    /**
     * The slugs of the shop entries, WooCommerce first, then the products, then the others in menu order.
     *
     * @param  array<int|string, array<int|string, mixed>>  $menu  the top-level entries, as `$menu` holds them
     * @param  list<string>  $include
     * @param  list<string>  $exclude
     * @return list<string>
     */
    public static function slugs(array $menu, array $include, array $exclude): array
    {
        $found = [];

        foreach ($menu as $entry) {
            $slug = is_string($entry[2] ?? null) ? $entry[2] : '';
            $id = is_string($entry[5] ?? null) ? $entry[5] : '';

            if ($slug === '' || str_starts_with($slug, 'separator') || in_array($slug, $exclude, true)) {
                continue;
            }

            if (in_array($slug, $include, true) || preg_match(self::PATTERN, $slug.' '.$id) === 1) {
                $found[] = $slug;
            }
        }

        $found = array_values(array_unique($found));

        // The sort is stable: entries of the same rank keep the order of the menu.
        usort($found, static fn (string $a, string $b): int => self::rank($a) <=> self::rank($b));

        return $found;
    }

    private static function rank(string $slug): int
    {
        return match ($slug) {
            'woocommerce' => 0,
            'edit.php?post_type=product' => 1,
            default => 2,
        };
    }
}
