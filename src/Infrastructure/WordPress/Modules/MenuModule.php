<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Menu\ContentEntries;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\AdminMenuRegrouping;

/**
 * Gathers entries of the side menu of the administration into groups, to have fewer of them.
 *
 * Option `content` (on by default): the post types that have an entry of their own are gathered into one, named by
 * `content_label`. `content_exclude` keeps post types apart; `content_only` names the ones to gather and turns the
 * automatic choice off. The media stay apart unless `content_only` names `attachment`.
 *
 * Option `groups`: a label, and the slugs of the entries it gathers (`edit.php`, `upload.php`,
 * `edit.php?post_type=page`, or the slug of a plugin page). Option `labels`: for a label, its text in each locale
 * (`'Content' => ['fr_FR' => 'Contenus']`), the one of the locale of the user is shown. Each group is one entry of the menu, placed where its
 * first entry was, with the icon of its first entry in the list. Its submenu lists each gathered entry, then the
 * screens under it, all of them kept. A group needs two entries that exist; the entries the configuration does not
 * name stay where they are. Off by default.
 */
final class MenuModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Menu;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if ($settings->groups('groups') === [] && ! $settings->flag('content')) {
            return;
        }

        $regrouping = new AdminMenuRegrouping(static fn (): array => self::groups($settings));
        $hooks->addFilter('parent_file', $regrouping->parentFile(...), PHP_INT_MAX);
        $hooks->addFilter('submenu_file', $regrouping->submenuFile(...), PHP_INT_MAX);
        $hooks->addAction('in_admin_header', $regrouping->restoreParentFile(...), 0, 0);
        $hooks->addAction('admin_print_styles', self::printStyles(...), 10, 0);
    }

    /**
     * The look of the rows of a group. No colour is set: the text takes the colour of the admin colour scheme, the
     * lines and tints are drawn from it, and the current row takes the accent of the scheme.
     */
    public static function printStyles(): void
    {
        echo '<style id="comb-menu">'
            .'#adminmenu .wp-submenu a.comb-entry,#adminmenu .wp-submenu a.comb-child{border-inline-start:3px solid transparent}'
            .'#adminmenu .wp-submenu a.comb-entry{font-weight:600}'
            .'#adminmenu .wp-submenu a.comb-entry:not(.wp-first-item){margin-top:6px;border-top:1px solid color-mix(in srgb,currentColor 18%,transparent)}'
            .'#adminmenu .wp-submenu a.comb-child{padding-inline-start:12px;font-size:12px;opacity:.8}'
            .'#adminmenu .wp-submenu a.comb-entry.current,#adminmenu .wp-submenu a.comb-child.current{border-inline-start-color:var(--wp-admin-theme-color,currentColor);opacity:1}'
            .'#adminmenu .wp-submenu .comb-icon{display:inline-block;width:16px;height:16px;margin-inline-end:6px;vertical-align:-3px;opacity:.8}'
            .'#adminmenu .wp-submenu .comb-icon:before{width:16px;height:16px;font-size:16px;line-height:16px}'
            .'#adminmenu .wp-submenu .comb-mask{background:currentColor;-webkit-mask:var(--comb-icon) center/contain no-repeat;mask:var(--comb-icon) center/contain no-repeat}'
            .'</style>';
    }

    /**
     * The groups to build: the ones of the configuration, which claim their entries first, then the content entry.
     * Labels are put in the language of the user who looks at the menu.
     *
     * @return array<string, list<string>>
     */
    private static function groups(ModuleSettings $settings): array
    {
        $labels = $settings->labels('labels');
        $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';
        $groups = [];

        foreach ($settings->groups('groups') as $label => $entries) {
            $groups[Labels::resolve($label, $labels, $locale)] = $entries;
        }

        if ($settings->flag('content')) {
            $only = $settings->list('content_only');
            $postTypes = array_values(get_post_types(['show_ui' => true, 'show_in_menu' => true], 'names'));
            $entries = ContentEntries::slugs($postTypes, $only, $settings->list('content_exclude'));

            if ($only === []) {
                $position = [];

                foreach (is_array($GLOBALS['menu'] ?? null) ? $GLOBALS['menu'] : [] as $key => $entry) {
                    $position[is_array($entry) && is_string($entry[2] ?? null) ? $entry[2] : ''] = (int) $key;
                }

                // The menu order for the post types, pages first.
                usort($entries, static fn (string $a, string $b): int => [$a !== 'edit.php?post_type=page', $position[$a] ?? PHP_INT_MAX] <=> [$b !== 'edit.php?post_type=page', $position[$b] ?? PHP_INT_MAX]);
            }

            $groups += [Labels::resolve($settings->string('content_label'), $labels, $locale) => $entries];
        }

        return $groups;
    }
}
