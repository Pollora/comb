<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * Puts the top-level entries of the side menu in the order the configuration gives.
 *
 * The entries it names come first, in its order; the others follow in the order they already had. A separator that
 * is not named stays with the entry before it, so a block of entries keeps its line when it moves, and a separator
 * is never left first, last, or next to another one. A separator that is named (`'separator1'`) is placed like any
 * entry. A slug that is not in the menu is ignored.
 */
final class MenuOrder
{
    /**
     * @param  list<string>  $slugs  the slugs of the top-level entries, in the order the menu has them
     * @param  list<string>  $order  the slugs to put first, in order
     * @return list<string>
     */
    public static function arrange(array $slugs, array $order): array
    {
        $present = array_flip($slugs);
        $named = [];

        foreach ($order as $slug) {
            if (isset($present[$slug]) && ! isset($named[$slug])) {
                $named[$slug] = true;
            }
        }

        // A unit is an entry and the separators that follow it without being named.
        $units = [];
        $last = null;

        foreach ($slugs as $slug) {
            if (self::isSeparator($slug) && ! isset($named[$slug]) && $last !== null) {
                $units[$last][] = $slug;

                continue;
            }

            $units[$slug] = [$slug];
            $last = $slug;
        }

        $arranged = [];

        foreach (array_keys($named) as $slug) {
            $arranged = [...$arranged, ...$units[$slug]];
            unset($units[$slug]);
        }

        foreach ($units as $unit) {
            $arranged = [...$arranged, ...$unit];
        }

        return self::tidy($arranged);
    }

    /**
     * Drops the separators at either end and the ones that follow another.
     *
     * @param  list<string>  $slugs
     * @return list<string>
     */
    private static function tidy(array $slugs): array
    {
        $result = [];

        foreach ($slugs as $slug) {
            if (self::isSeparator($slug) && ($result === [] || self::isSeparator($result[array_key_last($result)]))) {
                continue;
            }

            $result[] = $slug;
        }

        while ($result !== [] && self::isSeparator($result[array_key_last($result)])) {
            array_pop($result);
        }

        return $result;
    }

    private static function isSeparator(string $slug): bool
    {
        return str_starts_with($slug, 'separator');
    }
}
