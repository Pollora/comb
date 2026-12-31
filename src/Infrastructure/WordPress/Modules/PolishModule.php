<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Gives the administration a lighter, more even look. Pure CSS, printed in the administration only, plus one filter
 * for the status pills.
 *
 * Options, all on once the module is:
 *
 * - `cards`: the boxes (the meta boxes and dashboard widgets, the cards, the plugin cards) and the tables share one
 *   thin border, one corner radius and no shadow. The radius is the custom property `--comb-radius` (6px), which a
 *   stylesheet of the administration can set.
 * - `primary_actions`: the "Add" button next to the title of a screen (Add Post, Add Page, Add New Plugin...), which core
 *   draws as a secondary button, is filled with the accent of the colour scheme, like a primary button.
 * - `screen_links`: the two tabs under the admin bar, Screen Options and Help, become two small icons, a gear and a
 *   question mark, as in the WooCommerce header. While a panel is open the other icon stays, dimmed. Their text stays for screen readers and shows as a tooltip, through a
 *   one-line script printed in the footer. The panels they open are the ones of WordPress.
 * - `table_rows`: the rows of the lists are one even height (48px, the custom property `--comb-row-height`, from tablet
 *   width up), separated by one thin line, without the zebra, and the one under the pointer takes a faint tint of the
 *   accent. The table has no frame, and its header is plain grey text over one thin line.
 * - `content_panel`: the content area is a white panel (the canvas colour) against the menu, its top-left corner rounded
 *   with the corner `xl` of the design system, drawn in the colour of the menu so it follows any colour scheme. The
 *   header of the tables, the Screen Options bar and the footer take the colour of the panel. From tablet width up.
 * - `filter_tabs`: the filters above a list (All, Published, Trash...) become a segmented control: muted text on a faint
 *   track, the current one a white segment with a thin line, and no `|` between them (core prints them as text, which is hidden by a
 *   zero font size on the item).
 * - `status_pills`: the states WordPress prints after the title of a post in the lists (Draft, Pending, Scheduled,
 *   Private, Sticky...) become small pills, without the dash and the commas between them.
 *
 * No colour is hard-coded: borders and tints are drawn from the text colour with `color-mix()`, the pill of a
 * scheduled post takes the accent of the colour scheme, and the other tints are system colours. Off by default.
 */
final class PolishModule implements Module
{
    /** The corner radius, through one custom property. */
    private const string RADIUS = 'var(--comb-radius,6px)';

    /** The line of the cards and tables: a faint tint of the text colour. */
    private const string LINE = 'var(--comb-line,color-mix(in srgb,currentColor 14%,transparent))';

    public function key(): ModuleKey
    {
        return ModuleKey::Polish;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if (self::css($settings) !== '') {
            $hooks->addAction('admin_print_styles', static function () use ($settings): void {
                self::printStyles($settings);
            }, 10, 0);
        }

        if ($settings->flag('screen_links')) {
            $hooks->addAction('admin_print_footer_scripts', self::printTitles(...), 10, 0);
        }

        if ($settings->flag('status_pills')) {
            $hooks->addFilter('post_states_html', self::pills(...), 10, 2);
        }
    }

    /**
     * Prints the style block; nothing when no option asks for a rule.
     */
    public static function printStyles(ModuleSettings $settings): void
    {
        $css = self::css($settings);

        if ($css !== '') {
            echo '<style id="comb-polish">'.$css.'</style>';
        }
    }

    /**
     * The rules the options ask for, minified; empty when none does.
     */
    public static function css(ModuleSettings $settings): string
    {
        return ($settings->flag('cards') ? self::cards() : '')
            .($settings->flag('primary_actions') ? self::primaryActions() : '')
            .($settings->flag('screen_links') ? self::screenLinks() : '')
            .($settings->flag('content_panel') ? self::contentPanel() : '')
            .($settings->flag('filter_tabs') ? self::filterTabs() : '')
            .($settings->flag('table_rows') ? self::tableRows() : '')
            .($settings->flag('status_pills') ? self::pillStyles() : '')
            .self::menuWidth($settings->int('menu_width'))
            .self::foldedRail($settings->int('folded_width'));
    }

    /**
     * Gives the two icons the text they hide as a tooltip, and lets one take the place of the other: core hides the
     * other tab while a panel is open, so a click on an icon whose neighbour is open closes the neighbour first
     * and opens its own panel once that one is shut.
     */
    public static function printTitles(): void
    {
        echo '<script id="comb-polish-script">(function(){if(document.body.classList.contains("woocommerce-embed-page"))return;var q="#screen-meta-links .show-settings";document.querySelectorAll(q).forEach(function(b){b.title=b.textContent.trim()});'
            .'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(q);if(!b||b.getAttribute("aria-expanded")==="true"){return}'
            .'var o=document.querySelector(q+"[aria-expanded=true]");if(!o){return}e.preventDefault();e.stopImmediatePropagation();'
            .'new MutationObserver(function(m,w){if(o.getAttribute("aria-expanded")!=="true"){w.disconnect();b.click()}}).observe(o,{attributes:true,attributeFilter:["aria-expanded"]});o.click()},true)})()</script>';
    }

    /**
     * Rebuilds the states after a title as one pill each, in place of ` &mdash; Draft, Sticky`. The slug of the state
     * (`draft`, `pending`, `future`, `private`...) goes in a class, for the tint.
     *
     * @param  array<array-key, string>  $states  The states of the post, by slug.
     */
    public static function pills(string $html, array $states = []): string
    {
        if ($states === []) {
            return $html;
        }

        $pills = '';

        foreach ($states as $slug => $label) {
            $pills .= '<span class="post-state comb-pill comb-pill--'.preg_replace('/[^a-z0-9_-]/i', '', (string) $slug).'">'.$label.'</span>';
        }

        return ' '.$pills;
    }

    /**
     * The menu wider than the 160px of core, as in the site editor, with room at its sides. Core writes that width in
     * four places (the menu, the margin of the content and of the footer, the left of the fly-out submenus) and the Woo
     * header writes it a fifth. The entries are inset (their highlight is a rounded block), the admin bar takes the same
     * space at its two ends so that its icons sit above those of the menu, and the button that folds the menu sits at
     * the bottom of the bar. It applies where the menu is open: not folded, and above 960px, where core folds it by
     * itself. Nothing for 160 or less, or for no width; the width is capped at 400px.
     */
    private static function foldedRail(int $width): string
    {
        if ($width <= 36) {
            return '';
        }

        $w = min($width, 120).'px';
        $f = 'body.wp-admin.folded';

        return '@media (min-width:961px){'
            .$f.'{--comb-rail-width:'.$w.'}'
            .$f.' #adminmenuback,'.$f.' #adminmenuwrap,'.$f.' #adminmenu{width:'.$w.'}'
            .$f.' #wpcontent,'.$f.' #wpfooter{margin-inline-start:'.$w.'}'
            .$f.' .woocommerce-layout__header{width:calc(100% - '.$w.')}'
            .$f.' #adminmenu>li.menu-top{margin-inline:12px}'
            .$f.' #adminmenu li.menu-top,'.$f.' #adminmenu a.menu-top{border-radius:8px}'
            .$f.' #adminmenu .wp-menu-image{width:100%}'
            .$f.' #adminmenu .wp-submenu,'.$f.' #adminmenu li.opensub>.wp-submenu{inset-inline-start:calc(100% + 12px)}'
            .$f.' #adminmenu .wp-submenu::before{content:"";position:absolute;inset-block:0;inset-inline-start:-12px;width:12px}'
            .$f.' #adminmenu a.menu-top{box-shadow:none}'
            .$f.' #adminmenu a.wp-has-current-submenu::after,'.$f.' #adminmenu li.current a.current::after,'.$f.' #adminmenu li.menu-top::after{display:none}'
            .$f.' #adminmenu li.menu-top:not(.current,.wp-has-current-submenu):hover,'.$f.' #adminmenu li.menu-top.opensub:not(.current,.wp-has-current-submenu){background-color:color-mix(in srgb,white 10%,transparent)}'
            .$f.' #adminmenu li.menu-top:not(.current,.wp-has-current-submenu):hover>a.menu-top,'.$f.' #adminmenu li.menu-top.opensub:not(.current,.wp-has-current-submenu)>a.menu-top{background-color:transparent}'
            .$f.' #adminmenu li.menu-top.current:hover,'.$f.' #adminmenu li.menu-top.wp-has-current-submenu:hover{background-color:transparent}'
            .$f.' #adminmenu .wp-submenu{min-width:180px;padding:6px;border:0;border-radius:0;border-start-end-radius:8px;border-end-end-radius:8px;box-shadow:0 8px 24px color-mix(in srgb,black 28%,transparent)}'
            .$f.' #adminmenu .wp-submenu li>a{border-inline-start:0;border-radius:6px;padding-inline:12px;box-shadow:none}'
            .$f.' #adminmenu .wp-submenu li.current>a{background:color-mix(in srgb,currentColor 10%,transparent)}'
.$f.' #adminmenu .wp-submenu .wp-submenu-head{margin:0 0 2px;padding:6px 12px;border-inline-start:0;box-shadow:none;font-size:13px;font-weight:600;line-height:18px}'
.$f.' #adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head{background:transparent}'
            .$f.' #adminmenu .wp-submenu li>a:hover,'.$f.' #adminmenu .wp-submenu li>a:focus{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .'}';
    }

    private static function menuWidth(int $width): string
    {
        if ($width <= 160) {
            return '';
        }

        $w = min($width, 400).'px';
        $inset = '12px';
        $open = 'body.wp-admin:not(.folded)';

        return '@media (min-width:961px){'
            .$open.' #adminmenuback,'.$open.' #adminmenuwrap,'.$open.' #adminmenu{width:'.$w.'}'
            .$open.' #adminmenu .wp-submenu{width:auto}'
            .$open.' #adminmenu .wp-not-current-submenu .wp-submenu{inset-inline-start:calc(100% + 12px)}'
            .$open.' #adminmenu .wp-not-current-submenu .wp-submenu::before{content:"";position:absolute;inset-block:0;inset-inline-start:-12px;width:12px}'
            .$open.' #wpcontent,'.$open.' #wpfooter{margin-inline-start:'.$w.'}'
            .$open.' .woocommerce-layout__header{width:calc(100% - '.$w.')}'
            .$open.' #adminmenu>li{margin-inline:'.$inset.'}'
            .$open.' #adminmenu>li.menu-top,'.$open.' #adminmenu a.menu-top{border-radius:8px}'
            .$open.' #adminmenu a.menu-top{box-shadow:none}'
            .$open.' #adminmenu li.menu-top:not(.current,.wp-has-current-submenu):hover,'.$open.' #adminmenu li.menu-top.opensub:not(.current,.wp-has-current-submenu){background-color:color-mix(in srgb,white 10%,transparent)}'
            .$open.' #adminmenu li.menu-top:not(.current,.wp-has-current-submenu):hover>a.menu-top,'.$open.' #adminmenu li.menu-top.opensub:not(.current,.wp-has-current-submenu)>a.menu-top{background-color:transparent}'
            .$open.' #adminmenu li.menu-top.current:hover,'.$open.' #adminmenu li.menu-top.wp-has-current-submenu:hover{background-color:transparent}'
            .$open.' #adminmenu li.menu-top:not(.current,.wp-has-current-submenu)>a.menu-top:focus{background-color:color-mix(in srgb,white 10%,transparent)}'
            .$open.' #adminmenu .wp-has-current-submenu .wp-submenu,'.$open.' #adminmenu .wp-menu-open .wp-submenu{background:transparent}'
            .$open.' #adminmenu a.wp-has-current-submenu::after,'.$open.' #adminmenu>li.current>a.current::after,'.$open.' #adminmenu li.menu-top::after{display:none}'
            .$open.' #adminmenu .wp-submenu li>a{box-shadow:none}'
            .$open.' #adminmenu .wp-submenu li>a{border-inline-start:0;border-radius:6px;padding-inline:12px}'
            .$open.' #adminmenu .wp-submenu li.current>a{background:color-mix(in srgb,currentColor 10%,transparent)}'
            .$open.' #adminmenu .wp-submenu li>a:hover,'.$open.' #adminmenu .wp-submenu li>a:focus{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .$open.' #adminmenu .wp-not-current-submenu .wp-submenu{min-width:180px;padding:6px;border:0;border-radius:0;border-start-end-radius:8px;border-end-end-radius:8px;box-shadow:0 8px 24px color-mix(in srgb,black 28%,transparent)}'
            .'body.wp-admin #wpadminbar .ab-sub-wrapper{min-width:180px;border-radius:0 0 8px 8px;box-shadow:0 8px 24px color-mix(in srgb,black 28%,transparent)}'
            .'body.wp-admin #wpadminbar .ab-sub-wrapper>.ab-submenu{padding:6px;border-radius:0 0 8px 8px}'
            .'body.wp-admin #wpadminbar .ab-submenu .ab-item{border-radius:6px;padding-inline:12px}'
            .'body.wp-admin #wpadminbar .ab-top-menu>li:hover,body.wp-admin #wpadminbar .ab-top-menu>li.hover{background:transparent}'
            .'body.wp-admin #wpadminbar .ab-top-menu>li>.ab-item{box-sizing:border-box;height:36px;border-radius:8px}'
            .'body.wp-admin #wpadminbar .ab-top-menu>li:hover>.ab-item,body.wp-admin #wpadminbar .ab-top-menu>li.hover>.ab-item,body.wp-admin #wpadminbar .ab-top-menu>li>.ab-item:focus{background:color-mix(in srgb,white 10%,transparent);color:inherit}'
            .'body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li:hover>.ab-item .ab-label,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li.hover>.ab-item .ab-label,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li>.ab-item:focus .ab-label,'
            .'body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li:hover>.ab-item .ab-icon,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li:hover>.ab-item::before,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li:hover>.ab-item::after,'
            .'body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li.hover>.ab-item .ab-icon,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li.hover>.ab-item::before,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li>.ab-item:focus .ab-icon,body.wp-admin #wpadminbar:not(.mobile)>#wp-toolbar .ab-top-menu>li>.ab-item:focus::before{color:inherit}'
            .'body.wp-admin #wpadminbar .ab-submenu li:hover>.ab-item,body.wp-admin #wpadminbar .ab-submenu li>.ab-item:focus{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .$open.'{--comb-menu-width:'.$w.'}'
            .$open.':not(.comb-has-user) #adminmenu{display:flex;flex-direction:column;min-height:calc(100vh - var(--wp-admin--admin-bar--height,32px) - 24px)}'
            .$open.':not(.comb-has-user) #adminmenu #collapse-menu{margin-block-start:auto}'
            .$open.' #wpadminbar{box-sizing:border-box;padding-inline:'.$inset.'}'
            .'}';
    }

    /**
     * One look for every box, table and field: the same thin line, the same corners, no shadow. The tables turn to
     * separate borders so that the corners can be round; the clip keeps their cells inside, and unlike `hidden` it
     * leaves the sticky header of the lists working.
     * The fields, the buttons and the notices take the corner and the line of the design system of WordPress, the one
     * the block editor and the recent screens (Connectors) are drawn with; before WordPress 7, where it does not
     * exist, the fallbacks are its own values.
     */
    private static function cards(): string
    {
        $radius = self::RADIUS;
        $line = self::LINE;

        return '.postbox,.stuffbox,.card,.plugin-card{border:1px solid '.$line.';border-radius:'.$radius.';box-shadow:none}'
            .'.postbox .postbox-header,.postbox-header{border-block-end:1px solid '.$line.'}'
            .'.plugin-card-bottom{border-block-start:1px solid '.$line.';border-end-start-radius:'.$radius.';border-end-end-radius:'.$radius.'}'
            .'.widefat{border-collapse:separate;border-spacing:0;border:1px solid '.$line.';border-radius:'.$radius.';box-shadow:none;overflow:clip}'
            .'.widefat>thead>tr>*,.widefat>tbody>tr>*,.widefat>tfoot>tr>*{border-color:'.$line.'}'
            .'.widefat>tbody>tr:last-child>*{border-block-end:0}'
            .'.widefat>tfoot>tr>*{border-block-start:0}'
            .self::fields();
    }

    /**
     * The fields, the buttons and the notices: the corner of the cards, the neutral line of the design system, and
     * a notice that keeps its coloured edge but loses its shadow.
     */
    private static function fields(): string
    {
        $corner = self::RADIUS;
        $stroke = 'var(--wpds-color-stroke-surface-neutral,#c3c4c7)';
        $fields = implode(',', array_map(
            static fn (string $field): string => 'body.wp-admin.wp-core-ui '.$field,
            ['select', 'input[type=text]', 'input[type=search]', 'input[type=email]', 'input[type=url]', 'input[type=tel]', 'input[type=number]', 'input[type=password]', 'input[type=date]', 'textarea'],
        ));

        return $fields.'{border-radius:'.$corner.';border-color:'.$stroke.'}'
            .'body.wp-admin.wp-core-ui .button,body.wp-admin.wp-core-ui .button-primary,body.wp-admin.wp-core-ui .page-title-action{border-radius:'.$corner.'}'
            .'body.wp-admin.wp-core-ui .search-box input[type=search],body.wp-admin.wp-core-ui .search-box .button{min-height:36px}'
            .'body.wp-admin .notice,body.wp-admin div.updated,body.wp-admin div.error{border-radius:'.$corner.';box-shadow:none;border-block-color:'.self::LINE.';border-inline-end-color:'.self::LINE.'}';
    }

    /**
     * The content on a panel of the canvas colour, set against the menu. The inverted corner is a 12px square at the top
     * right of the menu background, in the colour of that background (so it follows the scheme), cut by a mask whose
     * disc is the rounded corner of the panel. It is on the menu, which is above the content in the stacking order.
     * `--comb-page` is the colour the header of the tables takes, so it is the panel's.
     */
    private static function contentPanel(): string
    {
        $corner = 'var(--wpds-border-radius-xl,12px)';

        return '@media (min-width:783px){'
            .'body.wp-admin #wpcontent,body.wp-admin #wpfooter{--comb-page:Canvas;background:Canvas}'
            .'body.wp-admin #wpcontent{min-height:calc(100vh - var(--wp-admin--admin-bar--height,32px))}'
            .'body.wp-admin:not(.woocommerce-embed-page) #wpbody-content>#screen-meta-links{background:var(--comb-tint,Canvas)}'
            .'#adminmenuback::after{content:"";position:absolute;top:var(--wp-admin--admin-bar--height,32px);inset-inline-start:100%;width:'.$corner.';height:'.$corner.';background-color:inherit;pointer-events:none;'
            .'-webkit-mask:radial-gradient(circle at 100% 100%,transparent '.$corner.',black 0);mask:radial-gradient(circle at 100% 100%,transparent '.$corner.',black 0)}'
            .'.rtl #adminmenuback::after{-webkit-mask:radial-gradient(circle at 0 100%,transparent '.$corner.',black 0);mask:radial-gradient(circle at 0 100%,transparent '.$corner.',black 0)}'
            .'}';
    }

    /**
     * The filters above a list as a segmented control: a faint track with rounded corners, the current filter a white
     * segment with a thin line. The `|` is a text node of the item, so the item has no font size and its link, which
     * holds the count, has the usual one.
     */
    private static function filterTabs(): string
    {
        $corner = 'var(--wpds-border-radius-lg,8px)';

        return '.subsubsub{display:inline-flex;flex-wrap:wrap;margin:10px 0 14px;background:color-mix(in srgb,currentColor 6%,Canvas);border-radius:'.$corner.'}'
            .'.subsubsub li{margin:0;font-size:0;color:inherit}'
            .'body.wp-admin .subsubsub a{display:block;padding:4px 14px;font-size:13px;line-height:18px;color:color-mix(in srgb,currentColor 62%,transparent);text-decoration:none;border:1px solid transparent;border-radius:'.$corner.'}'
            .'body.wp-admin .subsubsub a:hover,body.wp-admin .subsubsub a:focus{color:inherit}'
            .'body.wp-admin .subsubsub a.current{color:inherit;font-weight:400;background:Canvas;border-color:'.self::LINE.'}';
    }

    /**
     * The rows of the lists: one height, one line, no zebra, a faint accent under the pointer. The lines replace the
     * stripes, so the plugin rows that core tints on purpose (active, inactive, update) keep their own colour.
     * The row height is a minimum, a row with more content grows; it is below 783px that the table turns to cards.
     */
    private static function tableRows(): string
    {
        $row = '.wp-list-table tbody>tr';

        return '@media (min-width:783px){'
            .$row.'>*{height:var(--comb-row-height,48px);box-sizing:border-box;vertical-align:middle}'
            .'}'
            .'.wp-list-table.widefat{border:0;border-radius:0;background:transparent;box-shadow:none}'
            .'.wp-list-table.widefat>thead>tr>*{background:var(--comb-page,#f0f0f1);font-weight:400;color:color-mix(in srgb,currentColor 62%,transparent);border-block-end:1px solid '.self::LINE.'}'
            .'.wp-list-table.widefat td,.wp-list-table.widefat th{font-size:14px}'
            .$row.'>*{box-shadow:none;border-block-end:1px solid '.self::LINE.'}'
            .$row.':last-child>*{border-block-end:0}'
            .'.wp-list-table.striped>tbody>tr:nth-child(odd):where(:not(.active,.inactive,.update,.plugin-update-tr)){background-color:transparent}'
            .'.wp-list-table.widefat>tbody>tr:hover:not(.active,.inactive,.update,.plugin-update-tr){background-color:color-mix(in srgb,var(--wp-admin-theme-color,currentColor) 5%,transparent)}';
    }

    /**
     * The creation button, the first one after the title of the screen: the accent as background and the canvas colour
     * of the browser as text (white on the light administration), set 12px from the title instead of the 4px of core.
     * The hover is the darker accent core defines for its own buttons. The buttons that follow (Import, Export...) are
     * actions of plugins and stay secondary.
     */
    private static function primaryActions(): string
    {
        $accent = 'var(--wp-admin-theme-color,AccentColor)';
        $dark = 'var(--wp-admin-theme-color-darker-10,'.$accent.')';
        // A colour scheme may draw its primary controls as a gradient, with a text shadow, and another one for the hover,
        // through these properties: none otherwise.
        $gradient = 'var(--comb-action-gradient,none)';
        $gradientHover = 'var(--comb-action-gradient-hover,'.$gradient.')';
        $shadow = 'var(--comb-action-text-shadow,none)';
        // The border is part of the gradient: a scheme that draws one makes it transparent.
        $border = 'var(--comb-action-border,'.$accent.')';
        $borderHover = 'var(--comb-action-border,'.$dark.')';

        return '#wpbody-content .wrap .wp-heading-inline+.page-title-action,#wpbody-content .wrap .wp-heading-inline+.page-title-action:visited{margin-inline-start:12px;border-color:'.$border.';background:'.$accent.' '.$gradient.';background-origin:border-box;color:Canvas;text-shadow:'.$shadow.'}'
            .'#wpbody-content .wrap .wp-heading-inline+.page-title-action:hover,#wpbody-content .wrap .wp-heading-inline+.page-title-action:focus,#wpbody-content .wrap .wp-heading-inline+.page-title-action:active{border-color:'.$borderHover.';background:'.$dark.' '.$gradientHover.';background-origin:border-box;color:Canvas}';
    }

    /**
     * Screen Options and Help as WooCommerce draws them on its screens (which keep their own bar): a bar of 32px under the admin bar, with a faint
     * background and a line under it, from the colour scheme if it names them (`--comb-surface`, `--comb-line`), and the two icons at its end, a gear and a question mark, with no frame of their
     * own. The icon of the open panel gets a line of the accent under it. The text of the tabs goes (a font size of
     * zero keeps it for screen readers), the arrow gives way to a Dashicon, and the panels open under the bar, as wide as it is.
     */
    private static function screenLinks(): string
    {
        $scope = 'body:not(.woocommerce-embed-page) ';
        $button = $scope.'#screen-meta-links .screen-meta-toggle .show-settings';

        // The bar stays under the admin bar, like the one of WooCommerce, and above the panel it opens: the content is a
        // column, and the bar comes first in it. `--comb-bar-extra` tells the sticky header of the lists to sit under it.
        return $scope.'#wpbody-content:has(>#screen-meta-links){display:flex;flex-direction:column;--comb-bar-extra:32px}'
            .$scope.'#screen-meta-links{position:sticky;top:var(--wp-admin--admin-bar--height,32px);order:-1;z-index:4;display:flex;justify-content:flex-end;align-items:center;float:none;box-sizing:border-box;height:32px;margin:0 0 0 -20px;padding:0 12px 0 32px;'
            .'background:var(--comb-surface,color-mix(in srgb,currentColor 4%,transparent));border-bottom:1px solid '.self::LINE.'}'
            // The content has a margin of 20px on the left of the screen, 10px on a phone: the bar goes through it. The
            // admin bar is 46px high under 782px and scrolls away under 600px.
            .'@media (max-width:782px){'.$scope.'#screen-meta-links{top:46px;margin-left:-10px;padding-left:22px}'.$scope.'#screen-meta{margin-left:-10px}}'
            .'@media (max-width:600px){'.$scope.'#screen-meta-links{top:0}}'
            .$scope.'#screen-meta-links .screen-meta-toggle{position:static;float:none;margin:0;border:0;background:none;box-shadow:none;visibility:visible!important}'
            .$scope.'#screen-meta{margin:0 0 0 -20px;border-inline:0}'
            .$button.'{display:inline-flex;align-items:center;justify-content:center;width:34px;min-width:0;height:32px;margin:0;padding:0;font-size:0;line-height:0;'
            .'border:0;border-radius:0;background:transparent;box-shadow:none;opacity:.75}'
            .$button.':after{margin:0;padding:0;font-size:18px;content:"\f111" / ""}'
            .$scope.'#screen-meta-links #contextual-help-link:after{content:"\f223" / ""}'
            .$button.':hover{opacity:1}'
            // Core marks the button of the open panel itself, and swaps its arrow: the icon stays.
            .$button.'.screen-meta-active{opacity:1;box-shadow:inset 0 -2px 0 var(--wp-admin-theme-color,currentColor)}';
    }

    /**
     * The pills: a thin line, a faint fill, small type. Only the tint depends on the state; the text keeps the colour
     * of the page, so it stays readable in every colour scheme.
     */
    private static function pillStyles(): string
    {
        $pill = 'color-mix(in srgb,currentColor 18%,transparent)';

        return '.comb-pill{display:inline-block;margin-inline-end:6px;padding:1px 8px;border:1px solid '.$pill.';border-radius:999px;'
            .'background:color-mix(in srgb,currentColor 6%,transparent);font-size:11px;font-weight:400;line-height:1.7;white-space:nowrap}'
            .'.comb-pill--draft{background:color-mix(in srgb,GrayText 18%,transparent)}'
            .'.comb-pill--pending{border-color:color-mix(in srgb,Mark 70%,transparent);background:color-mix(in srgb,Mark 35%,transparent)}'
            .'.comb-pill--future{border-color:color-mix(in srgb,var(--wp-admin-theme-color,AccentColor) 50%,transparent);background:color-mix(in srgb,var(--wp-admin-theme-color,AccentColor) 14%,transparent)}'
            .'.comb-pill--private,.comb-pill--protected{border-style:dashed}';
    }
}
