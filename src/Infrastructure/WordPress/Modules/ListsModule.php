<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Makes the list tables of the administration, and the long settings screens, easier to use. Pure CSS, printed in the
 * administration only.
 *
 * Options, all on once the module is except `row_actions` (`density` is a choice):
 *
 * - `row_actions` (off): Edit, Trash, View and the other row actions are always visible instead of showing on hover, with
 *   larger touch targets under the mobile breakpoint of WordPress (782px).
 * - `row_ids` (on): the ID of the post is the first of the row actions, `ID: 42`, in every list of posts (posts, pages,
 *   custom post types, media), as WooCommerce does for its products, which keep their own. It is plain text a
 *   double click selects, for the REST API, a shortcode or a query.
 * - `sticky_save`: the Save button bar of the classic settings screens sticks to the bottom of the viewport.
 * - `sticky_header`: the header row of the list tables stays visible below the admin bar. The bulk actions bar scrolls
 *   away, with no background of its own.
 * - `density`: `comfortable` (the default, nothing changes) or `compact`, tighter rows in the list tables.
 *
 * No colour is set: text inherits from the admin colour scheme, tints are drawn from it with `color-mix()`, and the
 * only accent is the one of the scheme. Off by default.
 */
final class ListsModule implements Module
{
    /** The height of the admin bar, and its height under the mobile breakpoint. */
    private const string BAR = 'var(--wp-admin--admin-bar--height,32px)';

    private const string BAR_MOBILE = '46px';

    public function key(): ModuleKey
    {
        return ModuleKey::Lists;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if ($settings->flag('row_ids')) {
            // Last, so that a plugin that adds its own ID (WooCommerce does, at priority 100) has done it already.
            foreach (['post_row_actions', 'page_row_actions', 'media_row_actions'] as $filter) {
                $hooks->addFilter($filter, self::rowId(...), PHP_INT_MAX, 2);
            }
        }

        if (self::css($settings) === '') {
            return;
        }

        $hooks->addAction('admin_print_styles', static function () use ($settings): void {
            self::printStyles($settings);
        }, 10, 0);
    }

    /**
     * Puts `ID: 42` first among the row actions of a post, unless a plugin already has.
     */
    public static function rowId(mixed $actions, mixed $post = null): mixed
    {
        if (! is_array($actions) || isset($actions['id']) || isset($actions['comb-id']) || ! is_object($post) || ! isset($post->ID) || ! is_numeric($post->ID)) {
            return $actions;
        }

        return ['comb-id' => 'ID: '.(int) $post->ID] + $actions;
    }

    /**
     * Prints the style block; nothing when no option asks for a rule.
     */
    public static function printStyles(ModuleSettings $settings): void
    {
        $css = self::css($settings);

        if ($css !== '') {
            echo '<style id="comb-lists">'.$css.'</style>';
        }
    }

    /**
     * The rules the options ask for, minified; empty when none does.
     */
    public static function css(ModuleSettings $settings): string
    {
        $css = '';

        if ($settings->flag('row_actions')) {
            $css .= self::rowActions();
        }

        if ($settings->flag('row_ids')) {
            $css .= '.row-actions .comb-id{opacity:.7;user-select:all}';
        }

        if ($settings->flag('sticky_save')) {
            $css .= self::stickySave();
        }

        if ($settings->flag('sticky_header')) {
            $css .= self::stickyHeader();
        }

        if ($settings->choice('density') === 'compact') {
            $css .= self::compact();
        }

        return $css;
    }

    /**
     * Core moves the row actions off screen and brings them back on hover or focus. They stay in the flow instead.
     */
    private static function rowActions(): string
    {
        return '.wp-list-table .row-actions{position:static;left:auto}'
            .'@media (max-width:782px){'
            .'.wp-list-table .row-actions a{display:inline-block;padding:10px 6px;min-height:24px}'
            .'}';
    }

    /**
     * The bar sticks to the bottom edge of its form, for the forms that are the screen itself (a direct child of the
     * wrap), not the small ones of a widget (Quick Draft) or of the Screen Options panel.
     * It runs from the menu to the right edge, like the Screen Options bar: the wrap keeps 2px and 20px of margin and
     * the content 20px of padding (10px under 782px), which the negative margins take back. It wears the surface and
     * line colours of the scheme, and a solid fallback for the other schemes, so that the fields scrolling under it
     * never show through.
     * On a page shorter than the window the bar stays under the content, and its colour runs down to the bottom edge: a
     * solid shadow, spread 50vh and moved 50vh down, painted under the bar and clipped to its width and top, which
     * adds nothing to the scrollable area.
     * At the end of the page the bar rests on the foot of the content: the 65px that core keeps for the absolute footer (and its padding)
     * would leave a gap under it, so they go, and the footer follows the bar in the flow.
     */
    private static function stickySave(): string
    {
        $fill = 'linear-gradient(color-mix(in srgb,currentColor 4%,transparent),color-mix(in srgb,currentColor 4%,transparent)),Canvas';
        $bar = '#wpbody-content>.wrap>form>p.submit,#wpbody-content>.wrap>form>.submit';

        return $bar.'{position:sticky;bottom:0;z-index:5;margin:20px -20px 0 -22px;padding:12px 20px 12px 22px;color:inherit;'
            .'background:var(--comb-surface,'.$fill.');'
            .'border-top:1px solid var(--comb-line,color-mix(in srgb,currentColor 15%,transparent));'
            .'box-shadow:0 50vh 0 50vh var(--comb-surface,Canvas);clip-path:inset(0 0 -100vh 0)}'
            .'@media (max-width:782px){'.$bar.'{margin:20px -10px 0 -12px;padding:12px 10px 12px 12px}}'
            .'#wpbody-content:has(>.wrap>form>p.submit){padding-bottom:0}'
            .'#wpwrap:has(#wpbody-content>.wrap>form>p.submit) #wpfooter{position:static;padding-block:0}';
    }

    /**
     * The header row stays below the admin bar, which is 32px high, 46px under 782px and scrolls away under 600px, and
     * below the bar of Screen Options and Help, which sticks there too (`--comb-bar-extra`, set by the polish module or
     * for the pages of WooCommerce). The footer row repeats it, and goes.
     */
    private static function stickyHeader(): string
    {
        $fill = 'background:linear-gradient(color-mix(in srgb,currentColor 4%,transparent),color-mix(in srgb,currentColor 4%,transparent)),Canvas';

        $extra = 'var(--comb-bar-extra,0px)';

        return '.wp-list-table thead th,.wp-list-table thead td{position:sticky;top:calc('.self::BAR.' + '.$extra.');z-index:3;'.$fill.'}'
            .'@media (max-width:782px){'
            .'.wp-list-table thead th,.wp-list-table thead td{top:calc('.self::BAR_MOBILE.' + '.$extra.')}'
            .'}'
            .'@media (max-width:600px){'
            .'.wp-list-table thead th,.wp-list-table thead td{top:'.$extra.'}'
            .'}'
            // The header stays in view, so its twin under the table has nothing to add.
            .'.wp-list-table tfoot{display:none}'
            // The bar of WooCommerce is fixed under the admin bar, and is as high as the one of Comb.
            .'body.woocommerce-embed-page{--comb-bar-extra:32px}';
    }

    /**
     * Tighter rows, through one custom property that a theme of the admin can still override.
     */
    private static function compact(): string
    {
        return '.wp-list-table{--comb-row-padding:3px;--comb-row-height:0px}'
            .'@media (min-width:783px){'
            .'.wp-list-table tbody td,.wp-list-table tbody th:not(.check-column){padding-block:var(--comb-row-padding)}'
            .'}';
    }
}
