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
 * screen starts with its own content: a bell in the admin bar, with the number of notices you have not seen yet,
 * opens a drawer on the right of the screen that holds them.
 *
 * The bell is printed by WordPress in the admin bar, so that it does not pop in. A small script, printed in the footer
 * of the administration, moves the notices into the drawer, now and when a script adds one later. It does so when there
 * are at least `threshold` of them (1, so all of them). Each one gets an icon for its severity, drawn in the colour of
 * its own border, which the drawer then drops. The ones you have not seen yet are counted on the bell and marked in the
 * drawer; the browser remembers which it showed you. An empty drawer says `empty`. `title` and `empty` are shown in
 * the language of the user: `labels` gives a text by locale, as for the menu.
 *
 * Stay in place: errors, the notices of the settings API, and, on a screen you land on after an action (saved,
 * deleted, activated), the success notices, which are the answer to what you just did. WordPress cleans the address
 * of those arguments as the page loads, so the page notes them first (a class on `html`, set by a script of the head). The drawer closes with Escape,
 * a click outside it or the bell, and the focus goes back to the bell. Without JavaScript, or without the admin bar,
 * nothing changes. Nothing is printed on the site. Off by default.
 */
final class NoticesModule implements Module
{
    /** The script; the placeholder is replaced with its settings, as JSON. */
    private const string SCRIPT = <<<'JS'
(function(c){
var D=document,P='comb-notices',K='comb-notices-seen',SEL='.notice,.updated,.error,.update-nag',OUT='.inline,.below-h2,.hidden,[hidden]',
fb=D.documentElement.classList.contains(P+'-action'),hub=null;
function keep(n){return n.matches('.notice-error,.error,.settings-error')||(fb&&n.matches('.updated,.notice-success'));}
function seenGet(){try{return JSON.parse(localStorage.getItem(K))||[];}catch(e){return[];}}
function seenSet(a){try{localStorage.setItem(K,JSON.stringify(a.slice(-200)));}catch(e){}}
function hash(n){var t=(n.textContent||'').replace(/\s+/g,' ').trim(),h=5381,i;for(i=0;i<t.length;i++)h=((h<<5)+h+t.charCodeAt(i))|0;return String(h);}
function kind(n){return n.matches('.notice-error,.error')?'dismiss':n.matches('.notice-warning,.update-nag')?'warning':n.matches('.notice-success,.updated')?'yes-alt':'info';}
function el(t,k,x){var e=D.createElement(t);e.className=k;if(x)e.textContent=x;return e;}
function build(root,bell){
var item=bell.closest('li'),status=item.querySelector('.'+P+'__status'),badge=bell.querySelector('.'+P+'__count'),
drawer=el('aside',P+'__drawer'),head=el('h2',P+'__title',c.title),list=el('div',P+'__list'),empty=el('div',P+'__empty'),
open=false,started=false,seen=seenGet();
drawer.id=P+'-drawer';head.id=P+'-title';head.tabIndex=-1;drawer.setAttribute('aria-labelledby',head.id);
empty.appendChild(el('span','dashicons dashicons-bell')).setAttribute('aria-hidden','true');empty.appendChild(el('p','',c.empty));
drawer.appendChild(head);drawer.appendChild(list);drawer.appendChild(empty);D.body.appendChild(drawer);
function fresh(){return list.querySelectorAll('.is-unseen').length;}
function paint(){var f=fresh(),m=f?c.title+' ('+f+')':'';empty.hidden=list.children.length>0;badge.textContent=f?String(f):'';if(status.textContent!==m)status.textContent=m;}
function seenAll(){[].forEach.call(list.children,function(n){var h=n.getAttribute('data-comb-hash');if(h&&seen.indexOf(h)<0)seen.push(h);n.classList.remove('is-unseen');});seenSet(seen);paint();}
function show(on){open=on;bell.setAttribute('aria-expanded',on?'true':'false');drawer.hidden=!on;if(on){seenAll();head.focus({preventScroll:true});}}
function add(n){var h=hash(n),col='';
try{col=getComputedStyle(n).borderInlineStartColor;}catch(e){}
if(col&&!/\(0, 0, 0, 0\)$/.test(col))n.style.setProperty('--comb-severity',col);
var ic=el('span','dashicons dashicons-'+kind(n)+' '+P+'__icon');ic.setAttribute('aria-hidden','true');n.insertBefore(ic,n.firstChild);
n.setAttribute('data-comb-hash',h);
if(seen.indexOf(h)<0){n.classList.add('is-new','is-unseen');}
list.appendChild(n);}
function isHost(p){var end=root.querySelector('.wp-header-end');return p===root||(p.matches('.wrap')&&p.parentNode===root)||(!!end&&p===end.parentNode);}
function sweep(){
var end=root.querySelector('.wp-header-end'),hosts=[root],found=[];
[].forEach.call(root.children,function(w){if(w.matches('.wrap'))hosts.push(w);});
if(end&&hosts.indexOf(end.parentNode)<0)hosts.push(end.parentNode);
hosts.forEach(function(h){[].forEach.call(h.children,function(n){
if(n.matches(SEL)&&!n.matches(OUT)&&n.getClientRects().length&&!keep(n))found.push(n);
});});
if(found.length&&(started||found.length>=c.threshold)){found.forEach(add);started=true;}
if(open)seenAll();else paint();
}
bell.addEventListener('click',function(){show(!open);});
D.addEventListener('mousedown',function(e){if(open&&!drawer.contains(e.target)&&!item.contains(e.target))show(false);});
D.addEventListener('keydown',function(e){if(open&&e.key==='Escape'){show(false);bell.focus();}});
new MutationObserver(paint).observe(list,{childList:true});
new MutationObserver(function(ms){
if(!started&&c.threshold>1)return;
ms.forEach(function(m){[].forEach.call(m.addedNodes,function(n){
if(n.nodeType===1&&n.matches(SEL)&&!n.matches(OUT)&&!keep(n)&&isHost(n.parentNode)){add(n);started=true;}
});});
if(open)seenAll();else paint();
}).observe(root,{childList:true,subtree:true});
show(false);
return{sweep:sweep};
}
function release(){D.documentElement.classList.remove(P+'-pending');}
function run(){
release();
var root=D.getElementById('wpbody-content'),bell=D.querySelector('#wp-admin-bar-'+P+'-hub .'+P+'__bell');
if(!root||!bell||D.body.classList.contains('block-editor-page'))return;
if(!hub)hub=build(root,bell);
hub.sweep();
}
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
            $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';
            $empty = Labels::resolve($settings->string('empty') ?: 'No notifications', $settings->labels('labels'), $locale);

            echo '<script id="comb-notices-script">'.self::script($title(), $settings->int('threshold'), $empty).'</script>';
        }, 10, 0);
    }

    /**
     * The bell, printed in the admin bar by WordPress itself so that it is there from the first paint: the script only
     * fills the number and builds the drawer. The status next to it announces the notices you have not seen yet.
     */
    public static function bell(string $title): string
    {
        return '<button type="button" class="comb-notices__bell" aria-expanded="false" aria-controls="comb-notices-drawer">'
            .'<span class="ab-icon dashicons dashicons-bell" aria-hidden="true"></span>'
            .'<span class="screen-reader-text">'.htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE).'</span>'
            .'<span class="comb-notices__count"></span></button>'
            .'<span class="screen-reader-text comb-notices__status" role="status" aria-live="polite"></span>';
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
        echo '<script>var h=document.documentElement;h.classList.add("comb-notices-pending");if(/[?&](message|updated|settings-updated|saved|deleted|trashed|untrashed|locked|skipped|activate|activate-multi|deactivate|deactivate-multi|update|ids|doaction)=/.test(location.search))h.classList.add("comb-notices-action");setTimeout(function(){h.classList.remove("comb-notices-pending")},4000)</script>'
            .'<style id="comb-notices">'
            .'.comb-notices-pending #wpbody-content>:is(.notice,.updated,.update-nag):not(.notice-error,.error,.settings-error,.inline,.below-h2,.hidden),.comb-notices-pending #wpbody-content>.wrap>:is(.notice,.updated,.update-nag):not(.notice-error,.error,.settings-error,.inline,.below-h2,.hidden),.comb-notices-pending .wp-header-end~:is(.notice,.updated,.update-nag):not(.notice-error,.error,.settings-error,.inline,.below-h2,.hidden){display:none}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub>.ab-item{height:auto;padding:0}.comb-notices__drawer[hidden],#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count:empty{display:none}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell{display:flex;align-items:center;gap:4px;box-sizing:border-box;height:var(--wp-admin--admin-bar--height,32px);margin:0;padding:0 8px;border:0;background:transparent;color:inherit;font:inherit;cursor:pointer}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell:hover,#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell[aria-expanded=true]{background:color-mix(in srgb,currentColor 14%,transparent)}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell:focus-visible{outline:2px solid var(--wp-admin-theme-color,currentColor);outline-offset:-2px}'
            .'@media screen and (min-width:783px){#wpadminbar #wp-admin-bar-comb-notices-hub .dashicons{float:none;width:20px;height:20px;margin:0;font:normal 20px/1 dashicons;color:inherit}}'
            .'#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count{min-width:16px;padding:0 4px;box-sizing:border-box;border-radius:999px;background:var(--wp-admin-theme-color,currentColor);color:Canvas;font-size:11px;font-weight:600;line-height:16px;text-align:center}'
            .'.comb-notices__drawer{position:fixed;inset-block:var(--wp-admin--admin-bar--height,32px) 0;inset-inline-end:0;z-index:99998;box-sizing:border-box;width:380px;max-width:100vw;overflow:auto;background:Canvas;color:CanvasText;border-inline-start:1px solid color-mix(in srgb,currentColor 18%,transparent);box-shadow:0 0 24px -8px color-mix(in srgb,currentColor 45%,transparent)}'
            .'.comb-notices__title{position:sticky;inset-block-start:0;z-index:1;margin:0;padding:14px 16px;border-block-end:1px solid color-mix(in srgb,currentColor 18%,transparent);background:Canvas;font-size:14px;font-weight:600;line-height:1.4}'
            .'.comb-notices__list{padding:0 16px}'
            .'.comb-notices__list>*{display:flow-root;position:relative;box-sizing:border-box;width:auto!important;margin:0!important;padding-block:12px!important;padding-inline:30px 0!important;border:0!important;background:none!important;box-shadow:none!important}'
            .'.comb-notices__list>.is-dismissible{padding-inline-end:28px!important}'
            .'.comb-notices__list>*+*{border-block-start:1px solid color-mix(in srgb,currentColor 12%,transparent)!important}'
            .'.comb-notices__list>* p{margin:0 0 6px;padding:0}'
            .'.comb-notices__icon{position:absolute;inset-block-start:12px;inset-inline-start:0;width:20px;height:20px;font-size:20px;line-height:20px;color:var(--comb-severity,currentColor)}'
            .'.comb-notices__list>.is-new>.comb-notices__icon:after{content:"";position:absolute;inset-block-start:-2px;inset-inline-end:-3px;width:7px;height:7px;box-sizing:border-box;border:1px solid Canvas;border-radius:50%;background:var(--wp-admin-theme-color,currentColor)}'
            .'.comb-notices__empty{padding:40px 16px;text-align:center;opacity:.7}.comb-notices__empty[hidden]{display:none}'
            .'.comb-notices__empty .dashicons{width:48px;height:48px;font-size:48px;line-height:48px}.comb-notices__empty p{margin:8px 0 0}'
            .'.comb-notices__title:focus{outline:0}'
            .'.comb-notices__list a.notice-dismiss{position:static!important;float:none!important;display:block!important;margin:0!important;padding:6px 0 0!important;text-align:start!important}'
            .'.comb-notices__list a.notice-dismiss:before{position:static!important;float:none!important;display:inline-block!important;margin-inline-end:4px;vertical-align:middle}'
            .'@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-comb-notices-hub{display:block}.comb-notices__drawer{inset-block-start:46px;width:100%}#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__bell{position:relative;justify-content:center;width:52px;height:46px;padding:0}#wpadminbar #wp-admin-bar-comb-notices-hub .ab-icon{display:flex;align-items:center;justify-content:center;width:46px;height:46px;font:normal 26px/1 dashicons!important}#wpadminbar #wp-admin-bar-comb-notices-hub .ab-icon:before{position:static;top:auto}#wpadminbar #wp-admin-bar-comb-notices-hub .comb-notices__count{position:absolute;inset-block-start:6px;inset-inline-end:4px;min-width:14px;padding:0 3px;font-size:10px;line-height:14px}}'
            .'</style>';
    }

    /**
     * The script, with the title of the hub, the number of notices from which they are gathered, and the text of the
     * empty drawer.
     */
    public static function script(string $title, int $threshold, string $empty = 'No notifications'): string
    {
        $settings = json_encode(['title' => $title, 'threshold' => $threshold, 'empty' => $empty], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        return sprintf(self::SCRIPT, $settings);
    }
}
