<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Menu;

/**
 * The entries of the side menu that hold content: the ones of the post types.
 *
 * A post type is named by its name (`post`, `page`, `product`, `attachment`), and its entry in the menu is the one
 * WordPress gives it: `edit.php`, `edit.php?post_type=page`, `upload.php` for the media.
 */
final class ContentEntries
{
    /**
     * The slugs of the entries to gather.
     *
     * With `$only`, exactly those post types, in that order. Without it, every post type with an entry of its own, pages
     * first, but the ones in `$exclude` and the media, which stay apart unless `$only` names them.
     *
     * @param  list<string>  $postTypes  the post types that have an entry of their own in the menu
     * @param  list<string>  $only
     * @param  list<string>  $exclude
     * @return list<string>
     */
    public static function slugs(array $postTypes, array $only, array $exclude): array
    {
        if ($only === []) {
            // Pages first: the structure of the site comes before the rest. The others keep the order they were given.
            $names = array_values(array_diff($postTypes, $exclude, ['attachment']));
            $names = in_array('page', $names, true) ? ['page', ...array_values(array_diff($names, ['page']))] : $names;
        } else {
            $names = $only;
        }

        return array_values(array_unique(array_map(self::slug(...), $names)));
    }

    private static function slug(string $postType): string
    {
        return match ($postType) {
            'post' => 'edit.php',
            'attachment' => 'upload.php',
            default => 'edit.php?post_type='.$postType,
        };
    }
}
