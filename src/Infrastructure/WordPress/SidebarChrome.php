<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

/**
 * What the `menu` module adds around the side menu of the administration: the head of the admin bar, with the name of
 * the site over the width of the menu and the fold button at its end, and the card of the user, fixed at the bottom of
 * the menu, with the actions of the account in a box that opens above it, joined to the card. The renderers take plain
 * data and return markup, so that they hold no call to WordPress; the module reads the data.
 *
 * The admin bar is taller (the variable WordPress has for it) and its other items start where the content starts.
 * Everything is shown from 961 pixels wide only: below, the menu is folded or off-canvas, and the admin bar keeps the
 * name of the site and the account, as WordPress draws them. The width of the menu is the custom property
 * `--comb-menu-width`, which the `polish` module sets when it widens the menu, 160 pixels (WordPress) without it.
 *
 * @internal
 */
final class SidebarChrome
{
    /** The classes of `body` that tell the styles which blocks are there. */
    public const string HEAD_CLASS = 'comb-has-head';

    public const string USER_CLASS = 'comb-has-user';

    /** The height of the admin bar with the head, in pixels. */
    private const int BAR = 48;

    /** Radius, in pixels, of the corner that ties the bar and the menu to the content. */
    private const int CORNER = 12;

    /**
     * The title of the admin bar item of the site: its icon (or its first letter) and its name.
     */
    public static function headTitle(string $name, ?string $icon): string
    {
        $mark = $icon !== null && $icon !== ''
            ? '<img class="comb-site-head__icon" src="'.self::e($icon).'" alt="" width="28" height="28">'
            : '<span class="comb-site-head__icon comb-site-head__icon--letter" aria-hidden="true">'.self::e(mb_strtoupper(mb_substr($name, 0, 1))).'</span>';

        return $mark.'<span class="comb-site-head__name">'.self::e($name).'</span>';
    }

    /**
     * The title of the fold button of the admin bar: an arrow and the text for screen readers.
     */
    public static function foldTitle(string $label): string
    {
        return '<svg class="comb-fold__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="screen-reader-text">'.self::e($label).'</span>';
    }

    /**
     * The script of the fold button: it presses the button of WordPress, which keeps folding the menu and remembering it.
     */
    public static function script(): string
    {
        return 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("#wp-admin-bar-comb-fold");'
            .'if(!b){return}e.preventDefault();var c=document.getElementById("collapse-button");if(c){c.click()}});';
    }

    /**
     * The card of the user: the avatar (HTML WordPress builds) in a ring, the name and the role, a link to the profile,
     * and the actions in a box that opens on hover and on focus.
     *
     * @param  list<array{label: string, url: string, icon: string}>  $actions
     */
    public static function userCard(string $name, string $role, string $avatar, string $profileUrl, array $actions): string
    {
        $links = '';

        foreach ($actions as $action) {
            $links .= '<li><a href="'.self::e($action['url']).'">'.self::icon($action['icon']).'<span>'.self::e($action['label']).'</span></a></li>';
        }

        return '<li id="comb-user" class="comb-user"><div class="comb-user__box"><a class="comb-user__card" href="'.self::e($profileUrl).'">'.$avatar
            .'<span class="comb-user__text"><span class="comb-user__name">'.self::e($name).'</span>'
            .($role !== '' ? '<span class="comb-user__role">'.self::e($role).'</span>' : '').'</span>'
            .self::icon('chevron').'</a>'
            .'<div class="comb-user__pop"><ul class="wp-submenu comb-user__menu">'.$links.'</ul></div></div></li>';
    }

    /**
     * The actions of the account the filter returned, the ones that have a text and an address; `icon` names one of
     * the icons (`profile`, `logout`), anything else has none.
     *
     * @return list<array{label: string, url: string, icon: string}>
     */
    public static function actions(mixed $items): array
    {
        $actions = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item) && is_string($item['label'] ?? null) && is_string($item['url'] ?? null) && $item['label'] !== '' && $item['url'] !== '') {
                $actions[] = ['label' => $item['label'], 'url' => $item['url'], 'icon' => is_string($item['icon'] ?? null) ? $item['icon'] : ''];
            }
        }

        return $actions;
    }

    /**
     * The styles. Nothing is set for the colours: the blocks take the ones of the menu, the lines and tints are drawn
     * from them, the box of the actions is the menu colour with a tint of the text colour, as the card is when it is
     * open. The ring of the avatar is the gradient of the scheme when it has one.
     *
     * @param  string|null  $chrome  the colour of the bar and the menu (a hex colour), given so that the Site Editor,
     *                               which paints its own dark behind the content, takes the same one
     */
    public static function css(?string $chrome = null): string
    {
        $bar = 'var(--wp-admin--admin-bar--height,32px)';
        $all = 'body.wp-admin.'.self::HEAD_CLASS.' ';
        $head = 'body.wp-admin.'.self::HEAD_CLASS.':not(.folded) ';
        $slim = 'body.wp-admin.'.self::HEAD_CLASS.'.folded ';
        $user = 'body.wp-admin.'.self::USER_CLASS.' ';
        $folded = 'body.wp-admin.folded.'.self::USER_CLASS.' ';
        $tint = 'color-mix(in srgb,currentColor 14%,transparent)';
        $wash = static fn (int $percent): string => 'linear-gradient(color-mix(in srgb,currentColor '.$percent.'%,transparent),color-mix(in srgb,currentColor '.$percent.'%,transparent))';
        $item = '#wpadminbar .ab-top-menu>li>.ab-item,#wpadminbar #wp-admin-bar-top-secondary>li>.ab-item';
        $headLink = '#wpadminbar #wp-admin-bar-comb-site-head>.ab-item';
        $foldLink = '#wpadminbar #wp-admin-bar-comb-fold>.ab-item';

        return '#wpadminbar #wp-admin-bar-comb-site-head,#wpadminbar #wp-admin-bar-comb-fold,#adminmenu .comb-user{display:none}'
            .'@media (min-width:961px){'
            .'html.wp-toolbar:has(body.'.self::HEAD_CLASS.'){--wp-admin--admin-bar--height:'.self::BAR.'px}'
            // The taller admin bar: its items centred, and the menu below it.
            .$all.'#wpadminbar{height:'.$bar.'}'
            .$all.'#wpadminbar #wp-admin-bar-root-default>li:not(#wp-admin-bar-menu-toggle){display:flex;align-items:center;box-sizing:border-box;height:'.$bar.'}'
            // The fixed header of WooCommerce (its activity panel) sits under the taller bar, not behind it.
            .$all.'.woocommerce-layout__header{top:'.$bar.'}'
            .$all.'#wpadminbar #wp-admin-bar-root-default{float:left;gap:4px;height:'.$bar.'}'
            .$all.'#wpadminbar #wp-admin-bar-root-default>li>.ab-sub-wrapper{top:100%;margin:0}'
            .$all.str_replace(',', ','.$all, $item).'{display:flex;align-items:center;height:'.$bar.';line-height:'.$bar.'}'
            // The hover block of an item is as tall as the one of the side menu, not the whole bar.
            .$all.'#wpadminbar #wp-admin-bar-root-default>li:not([class*="site-status-badge"])>.ab-item{height:36px;line-height:36px}'
            .$all.'#wpadminbar .ab-item:before,'.$all.'#wpadminbar .ab-icon:before{position:static;float:none;top:auto;padding:0}'
            // The corner that ties the bar and the menu to the content: a quarter disc of the menu colour, cut out of a square
            // sitting against the menu at the top of the content.
            .$all.'#adminmenuwrap::after{content:"";position:absolute;inset-block-start:0;inset-inline-start:100%;width:'.self::CORNER.'px;height:'.self::CORNER.'px;background:inherit;pointer-events:none;-webkit-mask:radial-gradient(circle at 100% 100%,transparent '.(self::CORNER - 0.5).'px,black '.self::CORNER.'px);mask:radial-gradient(circle at 100% 100%,transparent '.(self::CORNER - 0.5).'px,black '.self::CORNER.'px)}'
            .'body.wp-admin.rtl.'.self::HEAD_CLASS.' #adminmenuwrap::after{-webkit-mask-image:radial-gradient(circle at 0 100%,transparent '.(self::CORNER - 0.5).'px,black '.self::CORNER.'px);mask-image:radial-gradient(circle at 0 100%,transparent '.(self::CORNER - 0.5).'px,black '.self::CORNER.'px)}'
            .'body.wp-admin.sticky-menu.'.self::HEAD_CLASS.' #adminmenuwrap{top:'.$bar.'}'
            // The site and the fold button, in the bar in both states, on the edge of the menu: the button is at the end
            // of the name when the menu is open, and in front of the name when it is folded.
            .$all.'#wpadminbar #wp-admin-bar-root-default{display:flex;align-items:center}'
            .$all.'#wpadminbar #wp-admin-bar-menu-toggle{display:none}'
            .$head.'#wpadminbar #wp-admin-bar-root-default>#wp-admin-bar-site-name,'.$all.'#adminmenu #collapse-menu{display:none}'
            .$slim.'#wpadminbar #wp-admin-bar-root-default>#wp-admin-bar-comb-site-head{display:none}'
            .$slim.'#wpadminbar #wp-admin-bar-site-name{margin-inline-start:14px}'
            .$head.'#wpadminbar{padding-inline-start:0}'
            .$all.'#wpadminbar #wp-admin-bar-comb-site-head{display:flex;order:-2}'
            .$all.'#wpadminbar #wp-admin-bar-comb-fold{display:flex;order:-1;width:32px}'
            .$all.$headLink.'{gap:10px;box-sizing:border-box;height:36px;padding:0 8px;border-radius:8px;font-weight:600;line-height:20px}'
            .$all.$headLink.':hover,'.$all.$headLink.':focus{background:'.$tint.';color:inherit}'
            .$all.'#wpadminbar .comb-site-head__icon{flex:none;width:24px;height:24px;border-radius:6px;object-fit:cover}'
            .$all.'#wpadminbar .comb-site-head__icon--letter{display:grid;place-items:center;background:'.$tint.';font-size:13px;line-height:1}'
            .$all.'#wpadminbar .comb-site-head__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .$all.$foldLink.'{justify-content:center;width:32px;height:32px;padding:0;border-radius:8px}'
            .$all.$foldLink.':hover,'.$all.$foldLink.':focus{background:'.$tint.';color:inherit}'
            .$all.'#wpadminbar #wp-admin-bar-comb-fold .comb-fold__icon{display:block;width:20px;height:20px}'
            .$head.'#wpadminbar #wp-admin-bar-comb-site-head{width:calc(var(--comb-menu-width,160px) - 52px);margin-inline:12px 0}'
            .$head.'#wpadminbar #wp-admin-bar-comb-fold{margin-inline:4px 18px}'
            .$slim.'#wpadminbar #wp-admin-bar-comb-fold{order:-1;justify-content:center;width:var(--comb-rail-width,36px);margin-inline:0}'
                        .$slim.'#wpadminbar #wp-admin-bar-comb-fold .comb-fold__icon{transform:scaleX(-1)}'
            // The card of the user, fixed at the bottom of the menu, which keeps room for it.
            .$user.'#adminmenu{padding-block-end:84px}'
            .$user.'#adminmenu .comb-user{display:block;position:fixed;inset-block-end:0;inset-inline-start:0;box-sizing:border-box;width:var(--comb-menu-width,160px);margin:0;padding:12px;background:inherit}'
            .$user.'#adminmenu .comb-user__box{position:relative;background:inherit}'
            .$user.'#adminmenu .comb-user__card,'.$user.'#adminmenu .comb-user__card:hover,'.$user.'#adminmenu .comb-user__card:focus{display:flex;align-items:center;gap:10px;padding:8px 10px 8px 8px;border-radius:12px;background-color:transparent;background-image:'.$wash(6).';box-shadow:none;line-height:16px}'
            .$user.'#adminmenu .comb-user:hover .comb-user__card,'.$user.'#adminmenu .comb-user:focus-within .comb-user__card{border-radius:0 0 12px 12px;background-image:'.$wash(14).'}'
            .$user.'#adminmenu .comb-user__card img{flex:none;box-sizing:content-box;width:32px;height:32px;padding:2px;border-radius:50%;background:var(--comb-action-gradient,'.$tint.')}'
            .$user.'#adminmenu .comb-user__text{display:flex;flex:1;flex-direction:column;min-width:0;gap:2px}'
            .$user.'#adminmenu .comb-user__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}'
            .$user.'#adminmenu .comb-user__role{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;opacity:.7}'
            .$user.'#adminmenu .comb-user__icon{flex:none;width:16px;height:16px;opacity:.6;transition:transform .15s}'
            .$user.'#adminmenu .comb-user:hover .comb-user__card .comb-user__icon,'.$user.'#adminmenu .comb-user:focus-within .comb-user__card .comb-user__icon{transform:rotate(180deg)}'
            // The box of actions, against the card and as wide as it: one block when open.
            .$user.'#adminmenu .comb-user__pop{display:none;position:absolute;inset-inline:0;bottom:100%;background:inherit}'
            .$user.'#adminmenu .comb-user:hover .comb-user__pop,'.$user.'#adminmenu .comb-user:focus-within .comb-user__pop{display:block}'
            .$user.'#adminmenu .comb-user__menu{position:static;width:auto;min-width:0;margin:0;padding:6px;border:0;border-radius:12px 12px 0 0;background-color:inherit;background-image:'.$wash(14).';box-shadow:0 -8px 16px color-mix(in srgb,black 18%,transparent)}'
            .$user.'#adminmenu .comb-user__menu a{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;box-shadow:none}'
            .$user.'#adminmenu .comb-user__menu a:hover,'.$user.'#adminmenu .comb-user__menu a:focus{background:'.$tint.';box-shadow:none}'
            .$user.'#adminmenu .comb-user__menu .comb-user__icon{opacity:.8;transform:none}'
            .$user.'#wpadminbar #wp-admin-bar-my-account{display:none}'
            // Folded menu: the avatar alone, with room around it; the box opens beside it and touches it.
            .$folded.'#adminmenu{padding-block-end:64px}'
            .$folded.'#adminmenu .comb-user{width:var(--comb-rail-width,36px);padding:8px 0 16px}'
            .$folded.'#adminmenu .comb-user__box{width:36px;margin-inline:auto}'
            .$folded.'#adminmenu .comb-user__card,'.$folded.'#adminmenu .comb-user__card:hover,'.$folded.'#adminmenu .comb-user__card:focus{justify-content:center;padding:0;border-radius:50%;background-image:none}'
            .$folded.'#adminmenu .comb-user:hover .comb-user__card,'.$folded.'#adminmenu .comb-user:focus-within .comb-user__card{border-radius:50%;border-start-end-radius:0;border-end-end-radius:0;background-image:'.$wash(14).'}'
            .$folded.'#adminmenu .comb-user__card img{width:24px;height:24px}'
            .$folded.'#adminmenu .comb-user__text,'.$folded.'#adminmenu .comb-user__card>.comb-user__icon{display:none}'
            .$folded.'#adminmenu .comb-user__pop{inset-inline:auto;inset-inline-start:100%;bottom:0;min-width:190px}'
            .$folded.'#adminmenu .comb-user__menu{border-radius:0;border-start-end-radius:12px;border-end-end-radius:12px;box-shadow:8px 0 16px color-mix(in srgb,black 18%,transparent)}'
            .'body.wp-admin.rtl.folded.'.self::USER_CLASS.' #adminmenu .comb-user__menu{box-shadow:-8px 0 16px color-mix(in srgb,black 18%,transparent)}'
            .($chrome !== null && preg_match('/^#[0-9a-f]{3,8}$/i', $chrome) === 1 ? $all.'.edit-site-layout{background-color:'.$chrome.'}'.$all.'.edit-site-sidebar__screen-wrapper>[class*="items-column"]>[class*="items-row"]:first-child{background-color:transparent}' : '')
            .'}';
    }

    /**
     * A small line icon, one of `chevron`, `profile`, `logout`; nothing for any other name.
     */
    private static function icon(string $name): string
    {
        $paths = [
            'chevron' => 'M5 12.5 10 7.5l5 5',
            'profile' => 'M10 9.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4 16.5c.7-2.8 3-4.3 6-4.3s5.3 1.5 6 4.3',
            'logout' => 'M8 4H5.5A1.5 1.5 0 0 0 4 5.5v9A1.5 1.5 0 0 0 5.5 16H8M12.5 6.5 16 10l-3.5 3.5M16 10H8',
        ];

        return isset($paths[$name])
            ? '<svg class="comb-user__icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><path d="'.$paths[$name].'" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
            : '';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
