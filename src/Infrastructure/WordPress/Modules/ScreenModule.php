<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Closure;
use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Sensible default Screen Options for the administration, so that a new account starts with a useful setup. The user
 * keeps the last word: a value saved from Screen Options always wins over these defaults.
 *
 * Options:
 * - `per_page` (50, 0 leaves WordPress alone): items per page of the list tables of the content types, the taxonomies,
 *   the users and the media library;
 * - `hidden_columns` (none): the columns hidden by default in the list tables, by id (`author`, `tags`, `comments`);
 * - `hidden_meta_boxes` (none): the meta boxes hidden by default on the edit screens, by id (`postcustom`, `slugdiv`).
 *
 * Off by default.
 */
final class ScreenModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Screen;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $perPage = $settings->int('per_page');
        $columns = $settings->list('hidden_columns');
        $boxes = $settings->list('hidden_meta_boxes');

        if ($perPage > 0) {
            // The content types and taxonomies are registered on init: their filters are added once they all are.
            $hooks->addAction('admin_init', static function () use ($hooks, $perPage): void {
                foreach (self::perPageOptions() as $option) {
                    $hooks->addFilter($option, self::perPage($option, $perPage));
                }
            }, 10, 0);
        }

        if ($columns !== []) {
            $hooks->addFilter('default_hidden_columns', self::hiddenByDefault($columns, 'manage%scolumnshidden'), 10, 2);
        }

        if ($boxes !== []) {
            $hooks->addFilter('default_hidden_meta_boxes', self::hiddenByDefault($boxes, 'metaboxhidden_%s'), 10, 2);
        }
    }

    /**
     * The names that are both the user option and the filter of the items per page of each list table.
     *
     * @return list<string>
     */
    public static function perPageOptions(): array
    {
        $options = ['users_per_page', 'upload_per_page'];

        foreach (get_post_types(['show_ui' => true]) as $type) {
            $options[] = "edit_{$type}_per_page";
        }

        foreach (get_taxonomies(['show_ui' => true]) as $taxonomy) {
            $options[] = "edit_{$taxonomy}_per_page";
        }

        return array_values(array_unique($options));
    }

    /**
     * A filter that gives the default number of items per page, unless the user saved one for this list.
     */
    public static function perPage(string $option, int $default): Closure
    {
        return static function (mixed $value) use ($option, $default): mixed {
            $saved = get_user_option($option);

            return is_numeric($saved) && (int) $saved > 0 ? $value : $default;
        };
    }

    /**
     * A filter that adds the ids to what WordPress hides by default, unless the user saved a choice for this screen.
     *
     * @param  list<string>  $ids  what to hide
     * @param  string  $optionFormat  the name of the user option that holds the choice, `%s` being the screen id
     */
    public static function hiddenByDefault(array $ids, string $optionFormat): Closure
    {
        return static function (mixed $hidden, mixed $screen = null) use ($ids, $optionFormat): mixed {
            if (! is_array($hidden) || ! is_object($screen) || ! isset($screen->id) || ! is_string($screen->id)) {
                return $hidden;
            }

            if (is_array(get_user_option(sprintf($optionFormat, $screen->id)))) {
                return $hidden;
            }

            return array_values(array_unique([...array_filter($hidden, is_string(...)), ...$ids]));
        };
    }
}
