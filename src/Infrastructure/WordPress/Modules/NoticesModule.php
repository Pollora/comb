<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Menu\Labels;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Gathers the notices plugins print above every screen of the administration into one collapsible panel, so that the
 * screen starts with its own content.
 *
 * The notices WordPress prints stay as they are until a small script, printed in the footer of the administration,
 * moves them into a panel titled `title` (`Notifications`, in the language of the user: `labels` gives a title its
 * text by locale, as for the menu). The panel shows the count and is collapsed when there are more notices than
 * `threshold` (2), open otherwise. Error notices stay above the panel, always visible. Without JavaScript nothing
 * changes. Nothing is printed on the site. Off by default.
 */
final class NoticesModule implements Module
{
    /** The script; the placeholder is replaced with its settings, as JSON. */
    private const string SCRIPT = <<<'JS'
(function(c){
var D=document,P='comb-notices';
function run(){
var root=D.getElementById('wpbody-content');
if(!root||D.body.classList.contains('block-editor-page')||D.querySelector('.'+P))return;
var end=root.querySelector('.wp-header-end'),hosts=end&&end.parentNode!==root?[root,end.parentNode]:[root],items=[];
hosts.forEach(function(h){[].forEach.call(h.children,function(n){
if(n.matches('.notice,.updated,.error,.update-nag')&&!n.matches('.inline,.below-h2,.hidden,[hidden]')&&n.getClientRects().length)items.push(n);
});});
var errors=items.filter(function(n){return n.matches('.notice-error,.error');}),
rest=items.filter(function(n){return errors.indexOf(n)<0;});
if(rest.length<2)return;
function el(t,k,x){var e=D.createElement(t);e.className=k;if(x)e.textContent=x;return e;}
var open=rest.length<=c.threshold,panel=el('div',P),h=el('h2',P+'__heading'),b=el('button',P+'__toggle'),list=el('div',P+'__list'),badge=el('span',P+'__count',String(rest.length));
list.id=P+'-list';b.type='button';b.setAttribute('aria-controls',list.id);
b.appendChild(el('span',P+'__chevron')).setAttribute('aria-hidden','true');
b.appendChild(el('span',P+'__title',c.title));b.appendChild(badge);
h.appendChild(b);panel.appendChild(h);panel.appendChild(list);
function show(on){open=on;b.setAttribute('aria-expanded',on?'true':'false');list.hidden=!on;panel.classList.toggle('is-open',on);}
b.addEventListener('click',function(){show(!open);});
rest[0].parentNode.insertBefore(panel,rest[0]);
errors.forEach(function(n){panel.parentNode.insertBefore(n,panel);});
rest.forEach(function(n){list.appendChild(n);});
show(open);
new MutationObserver(function(){var n=list.children.length;badge.textContent=String(n);if(!n)panel.hidden=true;}).observe(list,{childList:true});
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
        $hooks->addAction('admin_print_footer_scripts', static function () use ($settings): void {
            $locale = function_exists('determine_locale') ? determine_locale() : 'en_US';
            $title = Labels::resolve($settings->string('title'), $settings->labels('labels'), $locale);

            echo '<script id="comb-notices-script">'.self::script($title, $settings->int('threshold')).'</script>';
        }, 10, 0);
    }

    /**
     * The look of the panel. No colour is set: the text keeps the colour of the screen, the lines and tints are drawn
     * from it, and the accent is the one of the admin colour scheme.
     */
    public static function printStyles(): void
    {
        echo '<style id="comb-notices">'
            .'.comb-notices{margin:5px 0 15px;border:1px solid color-mix(in srgb,currentColor 18%,transparent);border-inline-start:4px solid var(--wp-admin-theme-color,currentColor);background:color-mix(in srgb,currentColor 4%,transparent)}'
            .'.comb-notices[hidden],.comb-notices__list[hidden]{display:none}'
            .'.comb-notices__heading{margin:0;padding:0;font-size:inherit;line-height:inherit}'
            .'.comb-notices__toggle{display:flex;align-items:center;gap:8px;box-sizing:border-box;width:100%;margin:0;padding:10px 12px;border:0;background:transparent;color:inherit;font:inherit;font-weight:600;text-align:start;cursor:pointer}'
            .'.comb-notices__toggle:focus-visible{outline:2px solid var(--wp-admin-theme-color,currentColor);outline-offset:-2px}'
            .'.comb-notices__chevron{flex:none;width:7px;height:7px;margin-inline:3px 4px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(-45deg)}'
            .'.comb-notices.is-open .comb-notices__chevron{transform:rotate(45deg)}'
            .'[dir=rtl] .comb-notices:not(.is-open) .comb-notices__chevron{transform:rotate(135deg)}'
            .'.comb-notices__count{min-width:1.6em;padding:0 6px;border:1px solid var(--wp-admin-theme-color,currentColor);border-radius:999px;font-size:12px;line-height:1.7;text-align:center}'
            .'.comb-notices__list{padding:0 12px 4px}'
            .'.comb-notices__list>*{margin:8px 0}'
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
