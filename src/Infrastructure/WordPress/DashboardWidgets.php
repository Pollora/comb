<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Domain\Dashboard\Meter;

/**
 * The HTML and the styles of the dashboard widgets. The renderers take plain data and return markup, so that they hold
 * no call to WordPress; the collectors at the end read what a widget shows from WordPress.
 *
 * @internal
 */
final class DashboardWidgets
{
    /** The identifiers of the widgets, which are also the ids of their boxes. */
    public const array IDS = ['comb_quick_actions', 'comb_updates', 'comb_server', 'comb_content'];

    /** The thin line between the rows of a widget: a faint tint of the text colour, or the one of the scheme. */
    private const string LINE = 'var(--comb-line,color-mix(in srgb,currentColor 14%,transparent))';

    /**
     * A grid of shortcuts.
     *
     * @param  list<array{label: string, url: string, icon: string}>  $tiles
     */
    public static function tiles(array $tiles): string
    {
        $html = '';

        foreach ($tiles as $tile) {
            $html .= '<a class="comb-tile" href="'.self::esc($tile['url']).'"><span class="dashicons dashicons-'.self::esc($tile['icon']).'" aria-hidden="true"></span><span>'.self::esc($tile['label']).'</span></a>';
        }

        return '<div class="comb-tiles">'.$html.'</div>';
    }

    /**
     * The updates that wait, one row each, and the two links under them. With none, a short sentence.
     *
     * @param  list<array{name: string, from: string, to: string, icon: string}>  $items
     * @param  array{check: string, all: string, checkUrl: string, allUrl: string, none: string}  $texts
     */
    public static function updates(array $items, int $shown, array $texts): string
    {
        if ($items === []) {
            return '<p class="comb-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span>'.self::esc($texts['none']).'</span></p>';
        }

        $html = '';

        foreach (array_slice($items, 0, max(1, $shown)) as $item) {
            $html .= '<li><a href="'.self::esc($texts['allUrl']).'"><span class="dashicons dashicons-'.self::esc($item['icon']).'" aria-hidden="true"></span>'
                .'<span class="comb-list__text"><strong>'.self::esc($item['name']).'</strong><small>'.self::esc($item['from']).' &rarr; '.self::esc($item['to']).'</small></span>'
                .'<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a></li>';
        }

        return '<ul class="comb-list">'.$html.'</ul>'
            .'<p class="comb-foot"><a href="'.self::esc($texts['checkUrl']).'">'.self::esc($texts['check']).'</a><a href="'.self::esc($texts['allUrl']).'">'.self::esc($texts['all']).'</a></p>';
    }

    /**
     * The versions as two facts and the gauges under them.
     *
     * @param  list<array{label: string, value: string}>  $facts
     * @param  list<array{label: string, meter: Meter}>  $meters
     */
    public static function server(array $facts, array $meters): string
    {
        $html = '<dl class="comb-facts">';

        foreach ($facts as $fact) {
            $html .= '<div><dt>'.self::esc($fact['label']).'</dt><dd>'.self::esc($fact['value']).'</dd></div>';
        }

        $html .= '</dl>';

        foreach ($meters as $row) {
            $meter = $row['meter'];
            $percent = rtrim(rtrim(number_format($meter->percent(), 1, '.', ''), '0'), '.');
            $html .= '<div class="comb-meter comb-meter--'.$meter->tone().'"><p><span>'.self::esc($row['label']).'</span><strong>'.self::esc($percent).' %</strong></p>'
                .'<div class="comb-meter__track" role="img" aria-label="'.self::esc($row['label'].' '.$percent.' %').'"><span style="width:'.self::esc($percent).'%"></span></div>'
                .'<small>'.self::esc(Meter::bytes($meter->used).' / '.Meter::bytes($meter->total)).'</small></div>';
        }

        return $html;
    }

    /**
     * A table of the content types and how many entries each holds.
     *
     * @param  list<array{label: string, url: string, published: int, draft: int, future: int}>  $rows
     * @param  array{published: string, draft: string, future: string}  $heads
     */
    public static function content(array $rows, array $heads): string
    {
        $html = '<table class="comb-counts"><thead><tr><td></td><th scope="col">'.self::esc($heads['published']).'</th><th scope="col">'.self::esc($heads['draft']).'</th><th scope="col">'.self::esc($heads['future']).'</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><th scope="row"><a href="'.self::esc($row['url']).'">'.self::esc($row['label']).'</a></th><td>'.$row['published'].'</td><td>'.$row['draft'].'</td><td>'.$row['future'].'</td></tr>';
        }

        return $html.'</tbody></table>';
    }

    /**
     * The title of a widget: the text, escaped, and its badge.
     */
    public static function title(string $text, string $badge = ''): string
    {
        return self::esc($text).$badge;
    }

    /**
     * The small figure beside the title of a widget.
     */
    public static function badge(int $count, string $tone = ''): string
    {
        if ($count <= 0) {
            return '';
        }

        return ' <span class="comb-badge'.($tone !== '' ? ' comb-badge--'.self::esc($tone) : '').'">'.$count.'</span>';
    }

    /**
     * The look of the widgets, and the typography of the boxes of the dashboard. No colour of the theme is set: the
     * text takes the colour of the page, the lines and tints are drawn from it, the accent is the one of the colour
     * scheme, and the gauges take the colours WordPress uses for a warning and for an error.
     */
    public static function css(bool $widgets, bool $native): string
    {
        $line = self::LINE;
        $css = '';

        if ($native) {
            $css .= 'body.index-php #wpbody-content>.wrap>h1{margin-block-end:16px;font-size:22px;font-weight:600}'
                .'#dashboard-widgets .postbox{padding:4px;border:1px solid '.$line.';border-radius:16px;background:color-mix(in srgb,currentColor 3%,Canvas);box-shadow:none}'
                .'#dashboard-widgets .postbox-header{border:0}'
                .'#dashboard-widgets .postbox-header .hndle{padding:10px 12px;font-size:14px;font-weight:600}'
                .'#dashboard-widgets .postbox-header .handle-actions{opacity:0;transition:opacity .15s}'
                .'#dashboard-widgets .postbox:hover .handle-actions,#dashboard-widgets .postbox:focus-within .handle-actions{opacity:1}'
                .'#dashboard-widgets .postbox>.inside{margin:0;padding:12px;overflow:hidden;border:1px solid '.$line.';border-radius:12px;background:Canvas}'
                .'#dashboard-widgets .postbox.closed>.inside{display:none}'
                .'#dashboard-widgets .activity-block:last-child,#dashboard-widgets .activity-block:last-child .subsubsub{padding-block-end:0;margin-block-end:0}'
                .'#dashboard-widgets #dashboard_activity>.inside{padding-block-end:0}';
        }

        if (! $widgets) {
            return $css;
        }

        $boxes = implode(',', array_map(static fn (string $id): string => '#dashboard-widgets #'.$id.'>.inside', self::IDS));

        return $css
            .$boxes.'{margin:0;padding:0}'
            .'#dashboard-widgets .hndle:has(.comb-badge){justify-content:flex-start}.comb-badge{display:inline-block;margin-inline-start:8px;padding:0 8px;border-radius:999px;background:color-mix(in srgb,currentColor 9%,transparent);font-size:11px;font-weight:400;line-height:20px;vertical-align:middle}'
            .'.comb-badge--warn{background:color-mix(in srgb,#dba617 28%,transparent)}'
            .'.comb-tiles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}'
            .'.comb-tile{display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px 8px;color:inherit;font-size:13px;text-align:center;text-decoration:none;border-block-end:1px solid '.$line.';border-inline-end:1px solid '.$line.'}'
            .'.comb-tile:nth-child(3n){border-inline-end:0}.comb-tile:nth-last-child(-n+3){border-block-end:0}'
            .'.comb-tile:hover,.comb-tile:focus{background:color-mix(in srgb,var(--wp-admin-theme-color,currentColor) 5%,transparent);color:inherit}'
            .'.comb-tile .dashicons{box-sizing:content-box;width:20px;height:20px;padding:10px;border-radius:50%;background:color-mix(in srgb,currentColor 7%,transparent);font-size:20px;line-height:20px}'
            .'.comb-list{margin:0;padding:0;list-style:none}.comb-list>li{margin:0}.comb-list>li+li{border-block-start:1px solid '.$line.'}'
            .'.comb-list a{display:flex;align-items:center;gap:12px;padding:10px 16px;color:inherit;text-decoration:none}'
            .'.comb-list a:hover,.comb-list a:focus{background:color-mix(in srgb,var(--wp-admin-theme-color,currentColor) 5%,transparent)}'
            .'.comb-list__text{flex:1;min-width:0}.comb-list small{display:block;opacity:.65}'
            .'.comb-foot{display:flex;justify-content:space-between;gap:12px;margin:0;padding:10px 16px;border-block-start:1px solid '.$line.';font-size:12px}'
            .'.comb-empty{display:flex;flex-direction:column;align-items:center;gap:8px;margin:0;padding:32px 16px;text-align:center}.comb-empty .dashicons{width:32px;height:32px;font-size:32px;color:var(--wp-admin-theme-color,currentColor)}'
            .'.comb-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));margin:0;border-block-end:1px solid '.$line.'}'
            .'.comb-facts>div{padding:12px 16px}.comb-facts>div+div{border-inline-start:1px solid '.$line.'}.comb-facts dt{opacity:.65}.comb-facts dd{margin:2px 0 0;font-weight:600}'
            .'.comb-meter{padding:12px 16px}.comb-meter+.comb-meter{border-block-start:1px solid '.$line.'}'
            .'.comb-meter p{display:flex;justify-content:space-between;margin:0 0 6px}.comb-meter small{display:block;margin-top:4px;opacity:.65}'
            .'.comb-meter__track{height:6px;border-radius:3px;background:color-mix(in srgb,currentColor 10%,transparent);overflow:hidden}'
            .'.comb-meter__track>span{display:block;height:100%;border-radius:3px;background:var(--wp-admin-theme-color,currentColor)}'
            .'.comb-meter--warn .comb-meter__track>span{background:#dba617}.comb-meter--bad .comb-meter__track>span{background:#d63638}'
            .'.comb-counts{width:100%;border-collapse:collapse}.comb-counts th,.comb-counts td{padding:8px 16px;font-weight:400;text-align:end}'
            .'.comb-counts thead th,.comb-counts thead td{opacity:.65;border-block-end:1px solid '.$line.'}'
            .'.comb-counts tbody th{text-align:start}.comb-counts tbody tr+tr>*{border-block-start:1px solid '.$line.'}';
    }

    /**
     * Escapes a text for HTML, in a text node or an attribute.
     */
    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
