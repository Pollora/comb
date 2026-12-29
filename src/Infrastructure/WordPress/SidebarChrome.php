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
     * The card of the user: the avatar (HTML WordPress builds), the name and the role, a link to the profile, and the
     * actions in a box that opens on hover and on focus.
     *
     * @param  list<array{label: string, url: string}>  $actions
     */
    public static function userCard(string $name, string $role, string $avatar, string $profileUrl, array $actions): string
    {
        $links = '';

        foreach ($actions as $action) {
            $links .= '<li><a href="'.self::e($action['url']).'">'.self::e($action['label']).'</a></li>';
        }

        return '<li id="comb-user" class="comb-user"><div class="comb-user__box"><a class="comb-user__card" href="'.self::e($profileUrl).'">'.$avatar
            .'<span class="comb-user__text"><span class="comb-user__name">'.self::e($name).'</span>'
            .($role !== '' ? '<span class="comb-user__role">'.self::e($role).'</span>' : '').'</span></a>'
            .'<div class="comb-user__pop"><ul class="wp-submenu comb-user__menu">'.$links.'</ul></div></div></li>';
    }

    /**
     * The actions of the account the filter returned, the ones that have a text and an address.
     *
     * @return list<array{label: string, url: string}>
     */
    public static function actions(mixed $items): array
    {
        $actions = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item) && is_string($item['label'] ?? null) && is_string($item['url'] ?? null) && $item['label'] !== '' && $item['url'] !== '') {
                $actions[] = ['label' => $item['label'], 'url' => $item['url']];
            }
        }

        return $actions;
    }

    /**
     * The styles. Nothing is set for the colours: the blocks take the ones of the menu, the lines and tints are drawn
     * from them, the box of the actions is the menu colour with a tint of the text colour, as the card is when it is
     * open.
     */
    public static function css(): string
    {
        $bar = 'var(--wp-admin--admin-bar--height,32px)';
        $head = 'body.wp-admin.'.self::HEAD_CLASS.':not(.folded) ';
        $user = 'body.wp-admin.'.self::USER_CLASS.' ';
        $folded = 'body.wp-admin.folded.'.self::USER_CLASS.' ';
        $tint = 'color-mix(in srgb,currentColor 14%,transparent)';
        $wash = 'linear-gradient('.$tint.','.$tint.')';
        $item = '#wpadminbar .ab-top-menu>li>.ab-item,#wpadminbar #wp-admin-bar-top-secondary>li>.ab-item';

        return '#wpadminbar #wp-admin-bar-comb-site-head,#wpadminbar #wp-admin-bar-comb-fold,#adminmenu .comb-user{display:none}'
            .'@media (min-width:961px){'
            .'html.wp-toolbar:has(body.'.self::HEAD_CLASS.'){--wp-admin--admin-bar--height:'.self::BAR.'px}'
            // The taller admin bar: its items centred, and the menu below it.
            .'body.wp-admin.'.self::HEAD_CLASS.' #wpadminbar{height:'.$bar.'}'
            .'body.wp-admin.'.self::HEAD_CLASS.' '.str_replace(',', ',body.wp-admin.'.self::HEAD_CLASS.' ', $item).'{display:flex;align-items:center;height:'.$bar.';line-height:'.$bar.'}'
            .'body.wp-admin.'.self::HEAD_CLASS.' #wpadminbar .ab-item:before,body.wp-admin.'.self::HEAD_CLASS.' #wpadminbar .ab-icon:before{position:static;float:none;top:auto;padding:0}'
            .'body.wp-admin.sticky-menu.'.self::HEAD_CLASS.' #adminmenuwrap{top:'.$bar.'}'
            // The head: the name of the site over the width of the menu, the fold button, then the content column.
            .$head.'#wpadminbar{padding-inline-start:0}'
            .$head.'#wpadminbar #wp-admin-bar-site-name,'.$head.'#adminmenu #collapse-menu{display:none}'
            .$head.'#wpadminbar #wp-admin-bar-comb-site-head{display:block;width:calc(var(--comb-menu-width,160px) - 52px);margin-inline:12px 0}'
            .$head.'#wpadminbar #wp-admin-bar-comb-site-head>.ab-item{gap:10px;width:100%;box-sizing:border-box;height:36px;margin-block:6px;padding:0 8px;border-radius:8px;font-weight:600;line-height:20px}'
            .$head.'#wpadminbar #wp-admin-bar-comb-site-head>.ab-item:hover,'.$head.'#wpadminbar #wp-admin-bar-comb-site-head>.ab-item:focus{background:'.$tint.';color:inherit}'
            .$head.'#wpadminbar .comb-site-head__icon{flex:none;width:24px;height:24px;border-radius:6px;object-fit:cover}'
            .$head.'#wpadminbar .comb-site-head__icon--letter{display:grid;place-items:center;background:'.$tint.';font-size:13px;line-height:1}'
            .$head.'#wpadminbar .comb-site-head__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .$head.'#wpadminbar #wp-admin-bar-comb-fold{display:block;width:32px;margin-inline:4px 18px}'
            .$head.'#wpadminbar #wp-admin-bar-comb-fold>.ab-item{justify-content:center;width:32px;height:32px;margin-block:8px;padding:0;border-radius:8px}'
            .$head.'#wpadminbar #wp-admin-bar-comb-fold>.ab-item:hover{background:'.$tint.'}'
            .$head.'#wpadminbar #wp-admin-bar-comb-fold .comb-fold__icon{display:block;width:20px;height:20px}'
            // The card of the user, fixed at the bottom of the menu, which keeps room for it.
            .$user.'#adminmenu{padding-block-end:74px}'
            .$user.'#adminmenu .comb-user{display:block;position:fixed;inset-block-end:0;inset-inline-start:0;box-sizing:border-box;width:var(--comb-menu-width,160px);margin:0;padding:12px;background:inherit}'
            .$user.'#adminmenu .comb-user__box{position:relative;background:inherit}'
            .$user.'#adminmenu .comb-user__card{display:flex;align-items:center;gap:10px;padding:8px;border-radius:8px;background-color:transparent;box-shadow:none;line-height:16px}'
            .$user.'#adminmenu .comb-user:hover .comb-user__card,'.$user.'#adminmenu .comb-user:focus-within .comb-user__card{border-radius:0 0 8px 8px;background-color:transparent;background-image:'.$wash.'}'
            .$user.'#adminmenu .comb-user__card:hover,'.$user.'#adminmenu .comb-user__card:focus{background-color:transparent;box-shadow:none}'
            .$user.'#adminmenu .comb-user__card img{flex:none;width:32px;height:32px;border-radius:50%}'
            .$user.'#adminmenu .comb-user__text{display:flex;flex-direction:column;min-width:0;gap:2px}'
            .$user.'#adminmenu .comb-user__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}'
            .$user.'#adminmenu .comb-user__role{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;opacity:.7}'
            // The box of actions, against the card and as wide as it: one block when open.
            .$user.'#adminmenu .comb-user__pop{display:none;position:absolute;inset-inline:0;bottom:100%;background:inherit}'
            .$user.'#adminmenu .comb-user:hover .comb-user__pop,'.$user.'#adminmenu .comb-user:focus-within .comb-user__pop{display:block}'
            .$user.'#adminmenu .comb-user__menu{position:static;width:auto;min-width:0;margin:0;padding:6px;border:0;border-radius:8px 8px 0 0;background-color:inherit;background-image:'.$wash.';box-shadow:0 -8px 16px color-mix(in srgb,black 18%,transparent)}'
            .$user.'#adminmenu .comb-user__menu a{display:block;padding:8px 12px;border-radius:6px;box-shadow:none}'
            .$user.'#adminmenu .comb-user__menu a:hover,'.$user.'#adminmenu .comb-user__menu a:focus{background:'.$tint.';box-shadow:none}'
            .$user.'#wpadminbar #wp-admin-bar-my-account{display:none}'
            // Folded menu: the avatar alone, the box opens beside it and touches it.
            .$folded.'#adminmenu{padding-block-end:48px}'
            .$folded.'#adminmenu .comb-user{width:36px;padding:6px 2px}'
            .$folded.'#adminmenu .comb-user__card{justify-content:center;padding:0}'
            .$folded.'#adminmenu .comb-user:hover .comb-user__card,'.$folded.'#adminmenu .comb-user:focus-within .comb-user__card{border-radius:8px 0 0 8px}'
            .$folded.'#adminmenu .comb-user__text{display:none}'
            .$folded.'#adminmenu .comb-user__pop{inset-inline:auto;inset-inline-start:100%;bottom:0;min-width:180px}'
            .$folded.'#adminmenu .comb-user__menu{border-radius:0 8px 8px 0;box-shadow:8px 0 16px color-mix(in srgb,black 18%,transparent)}'
            .'}';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
