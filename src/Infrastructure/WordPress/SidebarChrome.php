<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

/**
 * The two blocks the `menu` module adds to the side menu of the administration: the head, with the name of the site, and
 * the card of the user, with the actions of the account that open above it. The renderers take plain data and return
 * markup, so that they hold no call to WordPress; the module reads the data.
 *
 * The blocks are list items of the menu, put first and last by `order` (the menu is a column), and they are shown from
 * 961 pixels wide only: below, the menu is folded or off-canvas, and the admin bar keeps the name of the site and the
 * account, as WordPress draws them.
 *
 * @internal
 */
final class SidebarChrome
{
    /** The classes of `body` that tell the styles which blocks are there. */
    public const string HEAD_CLASS = 'comb-has-head';

    public const string USER_CLASS = 'comb-has-user';

    /**
     * The head: the icon of the site (or its first letter) and its name, as a link to the site.
     */
    public static function head(string $name, string $url, ?string $icon): string
    {
        $mark = $icon !== null && $icon !== ''
            ? '<img class="comb-site-head__icon" src="'.self::e($icon).'" alt="" width="28" height="28">'
            : '<span class="comb-site-head__icon comb-site-head__icon--letter" aria-hidden="true">'.self::e(mb_strtoupper(mb_substr($name, 0, 1))).'</span>';

        return '<li id="comb-site-head" class="comb-site-head"><a href="'.self::e($url).'">'.$mark
            .'<span class="comb-site-head__name">'.self::e($name).'</span></a></li>';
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

        return '<li id="comb-user" class="comb-user"><a class="comb-user__card" href="'.self::e($profileUrl).'">'.$avatar
            .'<span class="comb-user__text"><span class="comb-user__name">'.self::e($name).'</span>'
            .($role !== '' ? '<span class="comb-user__role">'.self::e($role).'</span>' : '').'</span></a>'
            .'<div class="comb-user__pop"><ul class="wp-submenu comb-user__menu">'.$links.'</ul></div></li>';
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
     * from them.
     */
    public static function css(): string
    {
        $big = '@media (min-width:961px){';
        $head = 'body.'.self::HEAD_CLASS.':not(.folded) ';
        $user = 'body.'.self::USER_CLASS.' ';

        return '#adminmenu .comb-site-head,#adminmenu .comb-user{display:none}'
            .$big
            .'body.'.self::HEAD_CLASS.' #adminmenu,'.$user.'#adminmenu{display:flex;flex-direction:column;position:relative;min-height:calc(100vh - 32px - 24px)}'
            .'#adminmenu #collapse-menu{order:98}'
            // The head: first row of the menu, the fold button at its end.
            .$head.'#adminmenu .comb-site-head{display:flex;order:-2;align-items:center;min-height:44px;margin:0 12px 4px;padding-inline-end:36px}'
            .$head.'#adminmenu .comb-site-head a{display:flex;flex:1;min-width:0;align-items:center;gap:10px;padding:6px 8px;border-radius:8px;font-weight:600;line-height:20px}'
            .$head.'#adminmenu .comb-site-head a:hover,'.$head.'#adminmenu .comb-site-head a:focus-visible{background:color-mix(in srgb,currentColor 10%,transparent)}'
            .$head.'#adminmenu .comb-site-head__icon{flex:none;width:28px;height:28px;border-radius:8px;object-fit:cover}'
            .$head.'#adminmenu .comb-site-head__icon--letter{display:grid;place-items:center;background:color-mix(in srgb,currentColor 14%,transparent);font-size:14px}'
            .$head.'#adminmenu .comb-site-head__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .$head.'#adminmenu #collapse-menu{position:absolute;inset-block-start:6px;inset-inline-end:12px;width:32px;margin:0;order:0}'
            .$head.'#adminmenu #collapse-button{width:32px;height:32px;border-radius:8px}'
            .$head.'#adminmenu #collapse-button .collapse-button-label{display:none}'
            .$head.'#adminmenu #collapse-button .collapse-button-icon{display:grid;place-items:center;width:32px;height:32px}'
            .$head.'#wpadminbar #wp-admin-bar-site-name{display:none}'
            // The card of the user, at the bottom of the menu.
            .$user.'#adminmenu .comb-user{display:block;position:relative;order:99;margin:12px 12px 12px;margin-block-start:auto}'
            .$user.'#adminmenu #collapse-menu{margin-block-start:12px}'
            .$user.'#adminmenu .comb-user__card{display:flex;align-items:center;gap:10px;padding:8px;border-radius:8px;line-height:16px}'
            .$user.'#adminmenu .comb-user:hover .comb-user__card,'.$user.'#adminmenu .comb-user:focus-within .comb-user__card{background:color-mix(in srgb,currentColor 10%,transparent)}'
            .$user.'#adminmenu .comb-user__card img{flex:none;width:32px;height:32px;border-radius:50%}'
            .$user.'#adminmenu .comb-user__text{display:flex;flex-direction:column;min-width:0;gap:2px}'
            .$user.'#adminmenu .comb-user__name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}'
            .$user.'#adminmenu .comb-user__role{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;opacity:.7}'
            // The box of actions: above the card, a transparent strip joins them so that the pointer can cross.
            .$user.'#adminmenu .comb-user__pop{display:none;position:absolute;inset-inline:0;bottom:100%;padding-block-end:6px;z-index:9999}'
            .$user.'#adminmenu .comb-user:hover .comb-user__pop,'.$user.'#adminmenu .comb-user:focus-within .comb-user__pop{display:block}'
            .$user.'#adminmenu .comb-user__menu{position:static;width:auto;min-width:0;margin:0;padding:6px;border:1px solid color-mix(in srgb,currentColor 14%,transparent);border-radius:8px;box-shadow:0 8px 24px color-mix(in srgb,black 28%,transparent)}'
            .$user.'#adminmenu .comb-user__menu a{display:block;padding:8px 12px;border-radius:6px}'
            .$user.'#adminmenu .comb-user__menu a:hover,'.$user.'#adminmenu .comb-user__menu a:focus{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .$user.'#wpadminbar #wp-admin-bar-my-account{display:none}'
            // Folded menu: the avatar alone, the box opens beside it.
            .'body.folded.'.self::USER_CLASS.' #adminmenu .comb-user{margin-inline:0}'
            .'body.folded.'.self::USER_CLASS.' #adminmenu .comb-user__card{justify-content:center;padding:6px 0}'
            .'body.folded.'.self::USER_CLASS.' #adminmenu .comb-user__text{display:none}'
            .'body.folded.'.self::USER_CLASS.' #adminmenu .comb-user__pop{inset-inline:auto;inset-inline-start:100%;bottom:0;padding-block-end:0;padding-inline-start:6px;min-width:180px}'
            .'}';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
