<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Menu\ContentEntries;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Menu\MenuOrder;
use Pollora\Comb\Domain\Menu\MenuTarget;
use Pollora\Comb\Domain\Menu\MenuTitles;
use Pollora\Comb\Domain\Menu\ShopEntries;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Infrastructure\WordPress\AdminMenuRegrouping;
use Pollora\Comb\Infrastructure\WordPress\SidebarChrome;
use WP_Admin_Bar;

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
 *
 * Option `shop`: `'off'` (the default), `'group'` or `'immersive'`. The entries WooCommerce and its extensions add (the
 * shop: WooCommerce, Products, Payments, Analytics, Marketing...) are gathered into one entry, named by `shop_label`
 * (`'Shop'`, shown as `Boutique` in French). With `'immersive'`, a screen of the shop shows only the shop in the menu,
 * each entry with its own submenu, under a link back to the dashboard; the other screens show the one entry. `shop_include`
 * adds slugs the detection does not know, `shop_exclude` keeps slugs out. The shop claims its entries before `content`.
 *
 * Three options work on their own, whether `content` and `groups` are on or not. `hide` lists the slugs taken off the
 * menu (`'tools.php'`, or `'options-general.php>options-discussion.php'` for a screen under an entry): a comfort, the
 * screens stay reachable by their address. `order` lists the slugs of the top-level entries to show first, in that
 * order. `rename` gives a slug a new text (`'edit-comments.php' => 'Feedback'`), which `labels` can translate; the
 * markup of the title, a counter for example, is kept.
 *
 * Two options put blocks around the menu, on by default, from 961 pixels wide (below it the menu is folded or off-canvas,
 * and the admin bar keeps what WordPress puts there). `site_header` makes the admin bar taller and puts the name of the
 * site, as a link to it, over the width of the menu, with the fold button at its end; the other items of the bar start
 * where the content starts. `user_card` puts the avatar, the name and
 * the role of the user fixed at the bottom of the menu, with the actions of the account (profile, log out) in a box that opens on hover
 * and on focus, and takes the account off the admin bar; the filter `comb_account_actions` adds actions to it.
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
        if ($settings->list('hide') !== []) {
            // After the plugins, which add their entries on `admin_menu` too, and before the regrouping, which runs
            // when the menu is printed: a hidden slug is then simply not there to gather.
            $hooks->addAction('admin_menu', static fn () => self::hide($settings->list('hide')), PHP_INT_MAX - 1, 0);
        }

        if ($settings->map('rename') !== []) {
            $hooks->addAction('admin_menu', static fn () => self::rename($settings), PHP_INT_MAX, 0);
        }

        if ($settings->list('order') !== []) {
            // WordPress sorts `$menu` after `admin_menu`, from the list of slugs `menu_order` gives, and only when
            // `custom_menu_order` is true. Moving the keys of `$menu` on `admin_menu` would be undone by that sort, and
            // by any plugin that reorders; being the last callback of both filters, we get the final say.
            $hooks->addFilter('custom_menu_order', static fn (): bool => true, PHP_INT_MAX);
            $hooks->addFilter('menu_order', static fn (mixed $slugs): mixed => self::order($slugs, $settings->list('order')), PHP_INT_MAX);
        }

        if ($settings->flag('site_header') || $settings->flag('user_card')) {
            self::registerChrome($hooks, $settings);
        }

        if ($settings->groups('groups') === [] && ! $settings->flag('content') && ! in_array($settings->choice('shop'), ['group', 'immersive'], true)) {
            return;
        }

        $section = static fn (array $menu): ?array => self::immersion($settings, $menu);
        $immersion = $settings->choice('shop') === 'immersive' ? $section : null;
        $regrouping = new AdminMenuRegrouping(static fn (): array => self::groups($settings), $immersion);
        $hooks->addFilter('parent_file', $regrouping->parentFile(...), PHP_INT_MAX);
        $hooks->addFilter('submenu_file', $regrouping->submenuFile(...), PHP_INT_MAX);
        $hooks->addAction('in_admin_header', $regrouping->restoreParentFile(...), 0, 0);
        $hooks->addAction('admin_print_styles', self::printStyles(...), 10, 0);
        $hooks->addAction('admin_print_footer_scripts', static function (): void {
            echo '<script id="comb-menu-script">'.AdminMenuRegrouping::keepOpenScript().'</script>';
        }, 20, 0);
    }

    /**
     * Takes entries and screens off the menu: `'tools.php'`, or `'parent>child'`.
     *
     * @param  list<string>  $slugs
     */
    public static function hide(array $slugs): void
    {
        foreach ($slugs as $slug) {
            $target = MenuTarget::parse($slug);

            if ($target->child === null) {
                remove_menu_page($target->parent);
            } else {
                remove_submenu_page($target->parent, $target->child);
            }
        }
    }

    /**
     * Gives entries and screens their new text, in the language of the user.
     */
    public static function rename(ModuleSettings $settings): void
    {
        $labels = $settings->labels('labels');
        $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';
        $titles = array_map(static fn (string $text): string => Labels::resolve($text, $labels, $locale), $settings->map('rename'));

        /** @var array<int|string, array<int|string, mixed>> $menu */
        $menu = is_array($GLOBALS['menu'] ?? null) ? $GLOBALS['menu'] : [];
        /** @var array<string, array<int|string, array<int|string, mixed>>> $submenu */
        $submenu = is_array($GLOBALS['submenu'] ?? null) ? $GLOBALS['submenu'] : [];

        [$GLOBALS['menu'], $GLOBALS['submenu']] = MenuTitles::apply($menu, $submenu, $titles);
    }

    /**
     * The `menu_order` filter: the slugs of the top-level entries, the configured ones first.
     *
     * @param  list<string>  $order
     */
    public static function order(mixed $slugs, array $order): mixed
    {
        if (! is_array($slugs) || ! array_is_list($slugs) || array_filter($slugs, is_string(...)) !== $slugs) {
            return $slugs;
        }

        /** @var list<string> $slugs */
        return MenuOrder::arrange($slugs, $order);
    }

    /**
     * The section of an immersive shop: its entries, and the text of the way back to the dashboard in the language of
     * the user; null when the shop has fewer than two entries, so that there is nothing to immerse in.
     *
     * @param  array<mixed>  $menu  the top-level entries, as `$menu` holds them
     * @return array{members: list<string>, back: string}|null
     */
    public static function immersion(ModuleSettings $settings, array $menu): ?array
    {
        /** @var array<int|string, array<int|string, mixed>> $entries */
        $entries = $menu;
        $members = ShopEntries::slugs($entries, $settings->list('shop_include'), $settings->list('shop_exclude'));

        if (count($members) < 2) {
            return null;
        }

        $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';

        return ['members' => $members, 'back' => Labels::resolve('Dashboard', $settings->labels('labels'), $locale)];
    }

    /**
     * The look of the rows of a group. No colour is set: the text takes the colour of the admin colour scheme, the
     * lines and tints are drawn from it, and the current row takes the accent of the scheme.
     */
    public static function printStyles(): void
    {
        echo '<style id="comb-menu">'
            .'#adminmenu .wp-submenu a.comb-entry,#adminmenu .wp-submenu a.comb-child{border-inline-start:3px solid transparent}'
            .'#adminmenu .wp-submenu a.comb-entry{display:flex;align-items:center;gap:6px;font-weight:600}'
            .'#adminmenu .wp-submenu a.comb-entry:not(.wp-first-item){position:relative;margin-top:6px}'
            .'#adminmenu .wp-submenu a.comb-entry:not(.wp-first-item)::before{content:"";position:absolute;inset-inline:0;top:-4px;height:1px;background:color-mix(in srgb,currentColor 18%,transparent);pointer-events:none}'
            .'#adminmenu .wp-submenu a.comb-child{padding-inline-start:12px;font-size:12px;opacity:.8}'
            .'#adminmenu .wp-submenu a.comb-entry.current,#adminmenu .wp-submenu a.comb-child.current{border-inline-start-color:var(--wp-admin-theme-color,currentColor);opacity:1}'
            .'#adminmenu .wp-submenu .comb-icon{flex:none;width:16px;height:16px;opacity:.8}'
            .'#adminmenu .wp-submenu .comb-icon:before{width:16px;height:16px;font-size:16px;line-height:16px}'
            .'#adminmenu .wp-submenu .comb-mask{background:currentColor;-webkit-mask:var(--comb-icon) center/contain no-repeat;mask:var(--comb-icon) center/contain no-repeat}'
            .'</style>';
    }

    /**
     * The colour of the bar and the menu: the first colour of the scheme the user picked (the darkest, the one of the
     * bar), or null when it cannot be told.
     */
    private static function chromeColour(): ?string
    {
        global $_wp_admin_css_colors;

        $picked = get_user_option('admin_color');
        $scheme = is_array($_wp_admin_css_colors) && is_string($picked) ? ($_wp_admin_css_colors[$picked] ?? null) : null;
        $colour = is_object($scheme) && isset($scheme->colors) && is_array($scheme->colors) ? ($scheme->colors[0] ?? null) : null;

        return is_string($colour) ? $colour : null;
    }

    /**
     * The head of the admin bar, with the name of the site and the fold button, and the card of the user in the menu.
     * Both are shown from 961 pixels wide only; below it, the admin bar keeps the name of the site and the account.
     */
    private static function registerChrome(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $head = $settings->flag('site_header');
        $card = $settings->flag('user_card');

        $hooks->addFilter('admin_body_class', static fn (mixed $classes): mixed => is_string($classes)
            ? $classes.($head ? ' '.SidebarChrome::HEAD_CLASS : '').($card ? ' '.SidebarChrome::USER_CLASS : '')
            : $classes, 10);
        if ($head) {
            $hooks->addAction('admin_bar_menu', static function (object $bar): void {
                if ((function_exists('is_admin') && ! is_admin()) || ! $bar instanceof WP_Admin_Bar) {
                    return;
                }

                $icon = get_site_icon_url(48);
                $bar->add_node(['id' => 'comb-site-head', 'title' => SidebarChrome::headTitle(wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES), $icon !== '' ? $icon : null), 'href' => home_url('/'), 'meta' => ['class' => 'comb-site-head']]);
                $bar->add_node(['id' => 'comb-fold', 'title' => SidebarChrome::foldTitle(__('Collapse Menu')), 'href' => '#', 'meta' => ['class' => 'comb-fold', 'title' => __('Collapse Menu')]]);
            }, 1, 1);
            $hooks->addAction('admin_print_footer_scripts', static function (): void {
                echo '<script id="comb-sidebar-script">'.SidebarChrome::script().'</script>';
            }, 10, 0);
        }

        if ($card) {
            $hooks->addAction('adminmenu', static function (): void {
                echo self::userCard();
            }, 10, 0);
        }

        $hooks->addAction('admin_print_styles', static function (): void {
            echo '<style id="comb-sidebar">'.SidebarChrome::css(self::chromeColour()).'</style>';
        }, 10, 0);
    }

    private static function userCard(): string
    {
        $user = wp_get_current_user();
        $roles = array_values($user->roles);
        $names = wp_roles()->get_names();
        $role = isset($roles[0]) ? translate_user_role($names[$roles[0]] ?? $roles[0]) : '';
        $actions = SidebarChrome::actions(apply_filters('comb_account_actions', [
            ['label' => __('Edit Profile'), 'url' => get_edit_profile_url(), 'icon' => 'profile'],
            ['label' => __('Log Out'), 'url' => wp_logout_url(), 'icon' => 'logout'],
        ]));

        return SidebarChrome::userCard($user->display_name, $role, (string) get_avatar($user->ID, 32, '', ''), get_edit_profile_url(), $actions);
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

        if (in_array($settings->choice('shop'), ['group', 'immersive'], true)) {
            /** @var array<int|string, array<int|string, mixed>> $menu */
            $menu = is_array($GLOBALS['menu'] ?? null) ? $GLOBALS['menu'] : [];
            $groups += [Labels::resolve($settings->string('shop_label'), $labels, $locale) => ShopEntries::slugs($menu, $settings->list('shop_include'), $settings->list('shop_exclude'))];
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
