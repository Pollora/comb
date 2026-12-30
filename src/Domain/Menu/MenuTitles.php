<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * Renames entries of the side menu.
 *
 * A title is HTML: a counter is a `<span>` after the words (`Plugins <span class="update-plugins">...</span>`). Only the
 * words change, the markup stays.
 */
final class MenuTitles
{
    private const array VOID = ['br', 'img', 'hr', 'input', 'wbr'];

    /**
     * The title with its text replaced by `$text`: the first run of text outside any tag. A title without text
     * (only an icon, say) is returned as it is.
     */
    public static function rename(string $title, string $text): string
    {
        $parts = preg_split('/(<[^>]*>)/', $title, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $title;
        }

        $depth = 0;

        foreach ($parts as $index => $part) {
            if (str_starts_with($part, '<')) {
                $depth += self::depth($part);

                continue;
            }

            if ($depth === 0 && trim($part) !== '') {
                preg_match('/^(\s*).*?(\s*)$/su', $part, $space);
                $parts[$index] = ($space[1] ?? '').htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false).($space[2] ?? '');

                return implode('', $parts);
            }
        }

        return $title;
    }

    /**
     * Renames top-level entries and screens: `'slug'` or `'parent>child'` => the new text.
     *
     * @param  array<int|string, array<int|string, mixed>>  $menu
     * @param  array<string, array<int|string, array<int|string, mixed>>>  $submenu
     * @param  array<string, string>  $titles  target => new text, already put in the language of the user
     * @return array{0: array<int|string, array<int|string, mixed>>, 1: array<string, array<int|string, array<int|string, mixed>>>}
     */
    public static function apply(array $menu, array $submenu, array $titles): array
    {
        foreach ($titles as $slug => $text) {
            $target = MenuTarget::parse($slug);

            if ($target->child === null) {
                foreach ($menu as $position => $entry) {
                    if (($entry[2] ?? null) === $target->parent && is_string($entry[0] ?? null)) {
                        $menu[$position][0] = self::rename($entry[0], $text);
                    }
                }

                continue;
            }

            foreach ($submenu[$target->parent] ?? [] as $position => $screen) {
                if (($screen[2] ?? null) === $target->child && is_string($screen[0] ?? null)) {
                    $submenu[$target->parent][$position][0] = self::rename($screen[0], $text);
                }
            }
        }

        return [$menu, $submenu];
    }

    /**
     * How a tag changes the depth: one more for an opening tag, one less for a closing one, none for the rest.
     */
    private static function depth(string $tag): int
    {
        if (str_starts_with($tag, '</')) {
            return -1;
        }

        if (str_ends_with($tag, '/>') || str_starts_with($tag, '<!') || preg_match('/^<([a-z0-9]+)/i', $tag, $name) !== 1) {
            return 0;
        }

        return in_array(strtolower($name[1]), self::VOID, true) ? 0 : 1;
    }
}
