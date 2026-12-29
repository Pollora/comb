<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\AdminMenuRegrouping;

/**
 * Gathers entries of the side menu of the administration into groups, to have fewer of them.
 *
 * Option `groups`: a label, and the slugs of the entries it gathers (`edit.php`, `upload.php`,
 * `edit.php?post_type=page`, or the slug of a plugin page). Each group is one entry of the menu, placed where its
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
        $groups = $settings->groups('groups');

        if ($groups === []) {
            return;
        }

        $regrouping = new AdminMenuRegrouping($groups);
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
            .'#adminmenu .wp-submenu a.comb-child{position:relative;padding-inline-start:34px;opacity:.9}'
            .'#adminmenu .wp-submenu a.comb-child:before{content:"";position:absolute;inset-block:0;inset-inline-start:22px;border-inline-start:1px solid color-mix(in srgb,currentColor 25%,transparent)}'
            .'#adminmenu .wp-submenu a.comb-entry.current,#adminmenu .wp-submenu a.comb-child.current{border-inline-start-color:var(--wp-admin-theme-color,currentColor);opacity:1}'
            .'#adminmenu .wp-submenu .comb-icon{display:inline-block;width:16px;height:16px;margin-inline-end:6px;vertical-align:-3px;opacity:.8}'
            .'#adminmenu .wp-submenu .comb-icon:before{width:16px;height:16px;font-size:16px;line-height:16px}'
            .'#adminmenu .wp-submenu .comb-mask{background:currentColor;-webkit-mask:var(--comb-icon) center/contain no-repeat;mask:var(--comb-icon) center/contain no-repeat}'
            .'</style>';
    }
}
