<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * Gathers top-level entries of the side menu into groups.
 *
 * WordPress has two levels, so a group is a top-level entry whose submenu lists, one after the other, each gathered
 * entry (a heading row that leads to its first screen) and the screens under it (rows set apart by the `comb-child`
 * class). The heading takes the class `comb-entry`. Nothing is dropped: every screen stays a row.
 *
 * A moved row is no longer under the parent that WordPress built its address from, so each address is worked out
 * from the original parent first and stored as the slug of the row.
 */
final class MenuRegrouper
{
    private const string PREFIX = 'comb-group-';

    /**
     * @param  array<int|string, array<int|string, mixed>>  $menu  the top-level entries, as `$menu` holds them
     * @param  array<string, array<int|string, array<int|string, mixed>>>  $submenu  the submenus, as `$submenu` holds them
     * @param  array<string, list<string>>  $groups  group label => the slugs of the entries it gathers, in order
     * @param  callable(string, string): string  $url  the address WordPress prints for a screen: parent slug, screen slug
     */
    public static function regroup(array $menu, array $submenu, array $groups, callable $url): Regrouping
    {
        $bySlug = [];

        foreach ($menu as $entry) {
            $slug = self::text($entry[2] ?? null);

            if ($slug !== '' && ! str_starts_with($slug, 'separator')) {
                $bySlug[$slug] = $entry;
            }
        }

        $plan = self::plan($groups, $bySlug);

        if ($plan === []) {
            return new Regrouping($menu, $submenu, [], []);
        }

        $groupOf = [];
        $rowOf = [];
        $entries = [];
        $slugs = [];

        foreach ($plan as $label => $members) {
            $slug = self::groupSlug($label, $slugs);
            $slugs[] = $slug;
            $submenu[$slug] = self::rows($members, $bySlug, $submenu, $url, $rowOf);
            $icon = self::text($bySlug[$members[0]][6] ?? null);
            $entries[$label] = [$label, 'read', $slug, $label, 'menu-top comb-group', $slug, $icon !== '' ? $icon : 'dashicons-admin-generic'];

            foreach ($members as $member) {
                $groupOf[$member] = $slug;
                // WordPress looks the current screen up in `$submenu` again after the filters (`get_admin_page_parent()`)
                // and would give `$parent_file` back to the old parent: the old submenus must be gone.
                unset($submenu[$member]);
            }
        }

        $placed = [];
        $result = [];

        foreach ($menu as $position => $entry) {
            $member = self::text($entry[2] ?? null);
            $label = self::labelOf($plan, $member);

            if ($label === null) {
                $result[$position] = $entry;
            } elseif (! isset($placed[$label])) {
                $placed[$label] = true;
                $result[$position] = $entries[$label];
            }
        }

        return new Regrouping($result, $submenu, $groupOf, $rowOf);
    }

    /**
     * The menu of an immersive section: a way back to the dashboard, then only the entries of the section, each with its
     * own submenu as WordPress built it. Every other entry is left out.
     *
     * @param  array<int|string, array<int|string, mixed>>  $menu
     * @param  array<string, array<int|string, array<int|string, mixed>>>  $submenu
     * @param  list<string>  $members  the slugs of the entries of the section
     * @param  string  $back  the text of the way back
     */
    public static function immerse(array $menu, array $submenu, array $members, string $back): Regrouping
    {
        $kept = [];

        foreach ($menu as $entry) {
            if (in_array(self::text($entry[2] ?? null), $members, true)) {
                $kept[] = $entry;
            }
        }

        if ($kept === []) {
            return new Regrouping($menu, $submenu, [], []);
        }

        $entries = [
            [$back, 'read', 'index.php', $back, 'menu-top comb-back', 'comb-back', 'dashicons-arrow-left-alt2'],
            ['', 'read', 'separator-comb', '', 'wp-menu-separator'],
            ...$kept,
        ];

        return new Regrouping($entries, array_intersect_key($submenu, array_flip($members)), [], []);
    }

    /**
     * The groups that can be made: the entries that exist, each claimed by the first group that names it, and only
     * the groups left with two entries or more.
     *
     * @param  array<string, list<string>>  $groups
     * @param  array<string, array<int|string, mixed>>  $bySlug
     * @return array<string, non-empty-list<string>>
     */
    private static function plan(array $groups, array $bySlug): array
    {
        $claimed = [];
        $plan = [];

        foreach ($groups as $label => $items) {
            $members = [];

            foreach ($items as $slug) {
                if (isset($bySlug[$slug]) && ! isset($claimed[$slug]) && ! in_array($slug, $members, true)) {
                    $members[] = $slug;
                }
            }

            if (count($members) >= 2) {
                $plan[$label] = $members;

                foreach ($members as $slug) {
                    $claimed[$slug] = true;
                }
            }
        }

        return $plan;
    }

    /**
     * @param  array<string, non-empty-list<string>>  $plan
     */
    private static function labelOf(array $plan, string $slug): ?string
    {
        foreach ($plan as $label => $members) {
            if (in_array($slug, $members, true)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * The rows of a group: for each entry its heading, then its other screens.
     *
     * @param  non-empty-list<string>  $members
     * @param  array<string, array<int|string, mixed>>  $bySlug
     * @param  array<string, array<int|string, array<int|string, mixed>>>  $submenu
     * @param  callable(string, string): string  $url
     * @param  array<string, string>  $rowOf
     * @return list<array<int, string>>
     */
    private static function rows(array $members, array $bySlug, array $submenu, callable $url, array &$rowOf): array
    {
        $rows = [];

        foreach ($members as $slug) {
            $entry = $bySlug[$slug];
            $title = self::text($entry[0] ?? null);
            $label = self::icon(self::text($entry[6] ?? null)).$title;
            $screens = array_values($submenu[$slug] ?? []);

            if ($screens === []) {
                $address = $url('admin.php', $slug);
                $rows[] = [$label, self::text($entry[1] ?? null), $address, $title, 'comb-entry'];
                $rowOf[$slug."\n".$slug] = $address;

                continue;
            }

            $first = self::text($screens[0][2] ?? null);
            $heading = $url($slug, $first);
            $rows[] = [$label, self::text($screens[0][1] ?? null), $heading, $title, 'comb-entry'];
            $rowOf[$slug."\n".$first] = $heading;

            foreach (array_slice($screens, 1) as $screen) {
                $screenSlug = self::text($screen[2] ?? null);

                if ($screenSlug === $slug) {
                    // The same screen as the entry itself: the heading already leads there.
                    $rowOf[$slug."\n".$screenSlug] = $heading;

                    continue;
                }

                $address = $url($slug, $screenSlug);
                $text = self::text($screen[0] ?? null);
                $rows[] = [$text, self::text($screen[1] ?? null), $address, self::text($screen[3] ?? $text), 'comb-child'];
                $rowOf[$slug."\n".$screenSlug] = $address;
            }
        }

        return $rows;
    }

    /**
     * The small icon put before the heading of an entry: its Dashicon, or its inline SVG drawn in the text colour.
     * Anything else (an icon font, an image address) is left out, as it could not follow the colour scheme.
     */
    private static function icon(string $icon): string
    {
        if (preg_match('/^dashicons-[a-z0-9-]+$/', $icon) === 1) {
            return '<span class="comb-icon dashicons-before '.$icon.'" aria-hidden="true"></span>';
        }

        if (preg_match('#^data:image/svg\+xml;base64,[A-Za-z0-9+/=]+$#', $icon) === 1) {
            return '<span class="comb-icon comb-mask" style="--comb-icon:url('.$icon.')" aria-hidden="true"></span>';
        }

        return '';
    }

    /**
     * @param  list<string>  $taken
     */
    private static function groupSlug(string $label, array $taken): string
    {
        $base = self::PREFIX.(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-') ?: substr(md5($label), 0, 8));
        $slug = $base;

        for ($n = 2; in_array($slug, $taken, true); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
