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
    private const string LINE = 'color-mix(in srgb,currentColor 14%,transparent)';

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
            .($settings->flag('status_pills') ? self::pillStyles() : '');
    }

    /**
     * Gives the two icons the text they hide as a tooltip.
     */
    public static function printTitles(): void
    {
        echo '<script id="comb-polish-script">document.querySelectorAll("#screen-meta-links .show-settings").forEach(function(b){b.title=b.textContent.trim()})</script>';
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
     * One look for every box and table: the same thin line, the same corners, no shadow. The tables turn to separate
     * borders so that the corners can be round; the clip keeps their cells inside, and unlike `hidden` it leaves the
     * sticky header of the lists working.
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
            .'.widefat>tfoot>tr>*{border-block-start:0}';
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
     * Screen Options and Help as icons: the text goes (a font size of zero keeps it for screen readers), the arrow of
     * the tab gives way to a Dashicon, a gear and a question mark, and the button loses its frame until it is hovered
     * or its panel is open.
     */
    private static function screenLinks(): string
    {
        $button = '#screen-meta-links .screen-meta-toggle .show-settings';

        return $button.'{display:inline-flex;align-items:center;justify-content:center;width:30px;min-width:0;height:28px;padding:0;font-size:0;line-height:0;'
            .'border-color:transparent;background:transparent;box-shadow:none;border-radius:'.self::RADIUS.';opacity:.65}'
            .$button.':after{margin:0;padding:0;font-size:18px;content:"\f111" / ""}'
            .'#screen-meta-links #contextual-help-link:after{content:"\f223" / ""}'
            // Core marks the button of the open panel itself, and swaps its arrow: the icon stays.
            .$button.':hover,'.$button.'.screen-meta-active{opacity:1;background:color-mix(in srgb,currentColor 8%,transparent)}'
            // Core hides the other tab while a panel is open, with an inline style. It stays, dimmed and out of reach:
            // opening a second panel on top of the first would stack the two.
            .'#screen-meta-links .screen-meta-toggle{visibility:visible!important}'
            .'#screen-meta-links:has(.screen-meta-active) .screen-meta-toggle:not(:has(.screen-meta-active)){opacity:.3;pointer-events:none}';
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
