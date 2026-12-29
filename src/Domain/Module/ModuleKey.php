<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Module;

/**
 * The modules of the package, by the key that configures them.
 *
 * The key is the name of the configuration entry (`'random_content' => false`) and, upper-cased behind `COMB_`, the
 * name of the constant or environment variable that switches the module on or off (`COMB_RANDOM_CONTENT=false`).
 */
enum ModuleKey: string
{
    /** The `/random/` redirect of WordPress 7.2, and its rewrite rules. */
    case RandomContent = 'random_content';

    /** The shortlink, the REST discovery links, the comment and extra feed links, and `X-Redirect-By`. */
    case HeadLinks = 'head_links';

    /** The emoji detection script and styles. */
    case Emoji = 'emoji';

    /** Pingbacks a post sends to the site itself. */
    case SelfPings = 'self_pings';

    /** RSS, RDF and Atom feeds, which then answer a 404. */
    case Feeds = 'feeds';

    /** The site as an oEmbed provider: `/embed/` pages, discovery links, the host script. */
    case Embeds = 'embeds';

    /** Pingbacks and trackbacks, sent and received, and enclosures. */
    case Pings = 'pings';

    /** Comments, closed by content type, and their administration screens. */
    case Comments = 'comments';

    /** Search results served from `/search/<terms>/` instead of `?s=<terms>`. */
    case NiceSearch = 'nice_search';

    /** The dashboard widgets, the footer, the prefetch of the administration assets, the admin bar. */
    case Admin = 'admin';

    /** The side menu, with entries gathered into groups. */
    case Menu = 'menu';

    /** The notices plugins print above every screen of the administration, gathered into one collapsible panel. */
    case Notices = 'notices';

    /** The lists of the administration: row actions always visible, sticky headers and Save bar, row density. */
    case Lists = 'lists';

    /** Default Screen Options of the administration: items per page, hidden columns, hidden meta boxes. */
    case Screen = 'screen';

    /** Widgets for the dashboard: quick actions, pending updates, server health, content counts. */
    case Dashboard = 'dashboard';

    /** The look of the administration: lighter cards and tables, a filled Add button, Screen Options and Help as icons, status pills in the lists. */
    case Polish = 'polish';

    /** The Pollora colour scheme of the administration, made the default one. */
    case Scheme = 'scheme';

    /**
     * Whether the module runs when the configuration says nothing about it.
     *
     * Only the modules that break nothing known are on by default. The Pollora colour scheme is the exception that is
     * wanted: it changes the colours of the administration, and nothing else, for the users who never picked a scheme.
     */
    public function enabledByDefault(): bool
    {
        return match ($this) {
            self::RandomContent, self::HeadLinks, self::Emoji, self::SelfPings, self::Scheme => true,
            self::Feeds, self::Embeds, self::Pings, self::Comments, self::NiceSearch, self::Admin, self::Menu, self::Notices, self::Lists, self::Screen, self::Dashboard, self::Polish => false,
        };
    }

    /**
     * The options of the module and their default values. A flag is a boolean; a choice holds one of a fixed set of strings; a list holds strings.
     *
     * @return array<string, int|bool|string|list<string>|array<string, list<string>>|array<string, string>|array<string, array<string, string>>>
     */
    public function defaultOptions(): array
    {
        return match ($this) {
            self::Emoji => ['front' => true, 'admin' => false],
            self::Pings => ['outgoing' => true, 'incoming' => true, 'enclosures' => true],
            self::Comments => ['close' => true, 'hide_ui' => true, 'keep' => ['product']],
            self::Admin => ['dashboard' => true, 'footer' => true, 'prefetch' => true, 'post_by_email' => true, 'wp_logo' => true, 'available_tools' => true, 'admin_bar' => false],
            self::Menu => ['content' => true, 'content_label' => 'Content', 'content_exclude' => [], 'content_only' => [], 'groups' => [], 'shop' => 'off', 'shop_label' => 'Shop', 'shop_include' => [], 'shop_exclude' => [], 'labels' => [], 'hide' => [], 'order' => [], 'rename' => [], 'site_header' => true, 'user_card' => true],
            self::Notices => ['threshold' => 1, 'title' => 'Notifications', 'empty' => 'No notifications', 'labels' => []],
            self::Lists => ['row_actions' => false, 'row_ids' => true, 'sticky_save' => true, 'sticky_header' => true, 'density' => 'comfortable'],
            self::Screen => ['per_page' => 50, 'hidden_columns' => [], 'hidden_meta_boxes' => []],
            self::Dashboard => ['style' => true, 'quick_actions' => true, 'updates' => true, 'updates_shown' => 5, 'server_health' => true, 'content' => true, 'labels' => []],
            self::Polish => ['cards' => true, 'primary_actions' => true, 'screen_links' => true, 'table_rows' => true, 'content_panel' => true, 'filter_tabs' => true, 'status_pills' => true, 'menu_width' => 240, 'folded_width' => 64],
            self::Scheme => ['default' => true],
            default => [],
        };
    }

    /**
     * Whether the option holds groups (a label and the list of strings it gathers) rather than a list of strings.
     */
    public function isGroupsOption(string $option): bool
    {
        return $this === self::Menu && $option === 'groups';
    }

    /**
     * Whether the option holds a map: a key, and the text it is given.
     */
    public function isMapOption(string $option): bool
    {
        return $this === self::Menu && $option === 'rename';
    }

    /**
     * Whether the option holds a whole number (never negative) rather than a flag, a text or a list.
     */
    public function isIntOption(string $option): bool
    {
        return ($this === self::Notices && $option === 'threshold') || ($this === self::Screen && $option === 'per_page') || ($this === self::Dashboard && $option === 'updates_shown') || ($this === self::Polish && ($option === 'menu_width' || $option === 'folded_width'));
    }

    /**
     * Whether the option holds translations: a label, and the text it shows for each locale.
     */
    public function isLabelsOption(string $option): bool
    {
        return ($this === self::Menu || $this === self::Notices || $this === self::Dashboard) && $option === 'labels';
    }

    /**
     * The values a choice option accepts, the first being its default; null for an option that is not a choice.
     *
     * @return list<string>|null
     */
    public function choices(string $option): ?array
    {
        return match (true) {
            $this === self::Lists && $option === 'density' => ['comfortable', 'compact'],
            $this === self::Menu && $option === 'shop' => ['off', 'group', 'immersive'],
            default => null,
        };
    }

    /**
     * Whether turning the module on or off changes the rewrite rules WordPress generates, so that the stored rules
     * have to be flushed once: the random content rules, and the trackback rules of each permalink.
     */
    public function changesRewriteRules(): bool
    {
        return match ($this) {
            self::RandomContent, self::Pings => true,
            default => false,
        };
    }

    /**
     * The constant, or environment variable, that switches the module on or off.
     */
    public function switchName(): string
    {
        return 'COMB_'.strtoupper($this->value);
    }
}
