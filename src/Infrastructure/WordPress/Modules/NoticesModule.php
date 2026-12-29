<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use WP_Admin_Bar;

/**
 * Gathers the notices plugins print above every screen of the administration into a notification hub, so that the
 * screen starts with its own content: a bell in the admin bar, with the number of notices, opens a drawer on the right
 * of the screen that holds them.
 *
 * The notices WordPress prints stay as they are until a small script, printed in the footer of the administration,
 * moves them into the drawer (the bell is printed by WordPress in the admin bar, so that it does not pop in; `title`, in the language of the user: `labels` gives a title its text by locale, as for
 * the menu). It does so when there are at least `threshold` of them (1, so all of them); fewer stay where they are. Error notices
 * stay above the content, always visible. The drawer closes with Escape, a click outside it or the bell. Without
 * JavaScript, or without the admin bar, nothing changes. Nothing is printed on the site. Off by default.
 */
final class NoticesModule implements Module
{
    /** The script; the placeholder is replaced with its settings, as JSON. */
    private const string SCRIPT = <<<'JS'
(function(c){
var D=document,P='comb-notices';
function gather(){
var root=D.getElementById('wpbody-content'),bell=D.querySelector('#wp-admin-bar-'+P+'-hub .'+P+'__bell');
if(!root||!bell||D.body.classList.contains('block-editor-page')||D.getElementById(P+'-drawer'))return;
var end=root.querySelector('.wp-header-end'),hosts=[root],items=[];
[].forEach.call(root.children,function(w){if(w.matches('.wrap'))hosts.push(w);});
if(end&&hosts.indexOf(end.parentNode)<0)hosts.push(end.parentNode);
hosts.forEach(function(h){[].forEach.call(h.children,function(n){
if(n.matches('.notice,.updated,.error,.update-nag')&&!n.matches('.inline,.below-h2,.hidden,[hidden]')&&n.getClientRects().length)items.push(n);
});});
var rest=items.filter(function(n){return!n.matches('.notice-error,.error');});
if(!rest.length||rest.length<c.threshold)return;
function el(t,k,x){var e=D.createElement(t);e.className=k;if(x)e.textContent=x;return e;}
var item=bell.parentNode,badge=bell.querySelector('.'+P+'__count'),
drawer=el('aside',P+'__drawer'),head=el('h2',P+'__title',c.title),list=el('div',P+'__list'),open=false;
drawer.id=P+'-drawer';badge.textContent=String(rest.length);
drawer.appendChild(head);drawer.appendChild(list);D.body.appendChild(drawer);
rest.forEach(function(n){list.appendChild(n);});
function show(on){open=on;bell.setAttribute('aria-expanded',on?'true':'false');drawer.hidden=!on;}
function outside(e){if(open&&!drawer.contains(e.target)&&!item.contains(e.target))show(false);}
bell.addEventListener('click',function(){show(!open);});
D.addEventListener('mousedown',outside);
D.addEventListener('keydown',function(e){if(open&&e.key==='Escape'){show(false);bell.focus();}});
new MutationObserver(function(){var n=list.children.length;badge.textContent=String(n);if(!n)show(false);}).observe(list,{childList:true});
show(false);
}
function release(){D.documentElement.classList.remove(P+'-pending');}
function run(){release();gather();}
function later(){setTimeout(run,0);}
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',later);else later();
window.addEventListener('load',run);
})(%s);
JS;

    public function key(): ModuleKey
    {
        return ModuleKey::Notices;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addAction('admin_print_styles', self::printStyles(...), 10, 0);
        $title = static function () use ($settings): string {
            $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';

            return Labels::resolve($settings->string('title'), $settings->labels('labels'), $locale);
        };
        $hooks->addAction('admin_bar_menu', static function (object $bar) use ($title): void {
            if ((function_exists('is_admin') && ! is_admin()) || ! $bar instanceof WP_Admin_Bar) {
                return;
            }

            $bar->add_node(['id' => 'comb-notices-hub', 'parent' => 'top-secondary', 'title' => self::bell($title()), 'meta' => ['class' => 'comb-notices-hub']]);
        }, 100, 1);
        $hooks->addAction('admin_print_footer_scripts', static function () use ($settings, $title): void {
            $title = $title();

            echo '<script id="comb-notices-script">'.self::script($title, $settings->int('threshold')).'</script>';
        }, 10, 0);
    }

    /**
     * The bell, printed in the admin bar by WordPress itself so that it is there from the first paint: the script only
     * fills the number and builds the drawer.
     */
    public static function bell(string $title): string
    {
        return '<button type="button" class="comb-notices__bell" aria-expanded="false" aria-controls="comb-notices-drawer">'
            .'<span class="ab-icon dashicons dashicons-bell" aria-hidden="true"></span>'
            .'<span class="screen-reader-text">'.htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE).'</span>'
            .'<span class="comb-notices__count"></span></button>';
    }

    /**
     * The look of the hub, and the guard that keeps the notices out of sight until the script has moved them: a class on
     * the page hides them, the script lifts it when it is done (and a timer does after 4 seconds, in case it never runs).
     * The look: No colour is set: the bell takes the colour of the admin bar, the drawer the colours of the
     * browser for a page (`Canvas`, `CanvasText`), the lines are drawn from them, and the accent is the one of the
     * admin colour scheme.
     */
    public static function printStyles(): void
    {
        echo '<script>document.documentElement.classList.add("comb-notices-pending");setTimeout(function(){document.documentElement.classList.remove("comb-notices-pending")},4000)</script>'
            .'<style id="comb-notices">'
            .'.comb-notices-pending #wpbody-content>:is(.notice,.updated,.update-nag):not(.notice-error,.error,.inline,.below-h2,.hidden),.comb-notices-pending #wpbody-content>.wrap>:is(.notice,.updated,.update-nag):not(.notice-error,.error,.inline,.below-h2,.hidden),.comb-notices-pending .wp-header-end~:is(.notice,.updated,.update-nag):not(.notice-error,.error,.inline,.below-h2,.hidden){display:none}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub>.ab-item{height:auto;padding:0}.comb-notices__drawer[hidden],#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count:empty{display:none}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell{display:flex;align-items:center;gap:4px;box-sizing:border-box;height:32px;margin:0;padding:0 8px;border:0;background:transparent;color:inherit;font:inherit;cursor:pointer}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell:hover,#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell[aria-expanded=true]{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell:focus-visible{outline:2px solid var(--wp-admin-theme-color,currentColor);outline-offset:-2px}'
            .'@media screen and (min-width:783px){#wpadminbar #wp-admin-bar-comb-notices-hub .dashicons{float:none;width:20px;height:20px;margin:0;font:normal 20px/1 dashicons;color:inherit}}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count{min-width:16px;padding:0 4px;box-sizing:border-box;border-radius:999px;background:var(--wp-admin-theme-color,currentColor);color:Canvas;font-size:11px;font-weight:600;line-height:16px;text-align:center}'
            .'.comb-notices__drawer{position:fixed;inset-block:32px 0;inset-inline-end:0;z-index:99998;box-sizing:border-box;width:380px;max-width:100vw;overflow:auto;background:Canvas;color:CanvasText;border-inline-start:1px solid color-mix(in srgb,currentColor 18%,transparent);box-shadow:0 0 24px -8px color-mix(in srgb,currentColor 45%,transparent)}'
            .'.comb-notices__title{position:sticky;inset-block-start:0;z-index:1;margin:0;padding:14px 16px;border-block-end:1px solid color-mix(in srgb,currentColor 18%,transparent);background:Canvas;font-size:14px;font-weight:600;line-height:1.4}'
            .'.comb-notices__list{padding:12px 16px}'
            .'.comb-notices__list>*{margin:0 0 12px!important;width:auto!important;box-sizing:border-box}'
            .'.comb-notices__list>*{display:flow-root;position:relative}'
            .'.comb-notices__list a.notice-dismiss{position:static!important;float:none!important;display:block!important;margin:0!important;padding:6px 0 0!important;text-align:start!important}'
            .'.comb-notices__list a.notice-dismiss:before{position:static!important;float:none!important;display:inline-block!important;margin-inline-end:4px;vertical-align:middle}'
            .'@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-comb-notices-hub{display:block}.comb-notices__drawer{inset-block-start:46px;width:100%}#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell{position:relative;justify-content:center;width:52px;height:46px;padding:0}#wpadminbar #wp-admin-bar-comb-notices-hub .ab-icon{display:flex;align-items:center;justify-content:center;width:46px;height:46px;font:normal 26px/1 dashicons!important}#wpadminbar #wp-admin-bar-comb-notices-hub .ab-icon:before{position:static;top:auto}#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count{position:absolute;inset-block-start:6px;inset-inline-end:4px;min-width:14px;padding:0 3px;font-size:10px;line-height:14px}}'
            .'</style>';
    }

    /**
     * The script, with the title of the panel and the number of notices above which it starts collapsed.
     */
    public static function script(string $title, int $threshold): string
    {
        $settings = json_encode(['title' => $title, 'threshold' => $threshold], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        return sprintf(self::SCRIPT, $settings);
    }
}
