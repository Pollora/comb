<?php

declare(strict_types=1);

/*
 * Comb: what to turn off. On Pollora, publish this file with
 *
 *     php artisan vendor:publish --tag=comb-config
 *
 * It lands in config/pollora/comb.php. On a classic WordPress or Bedrock, define the same array as the COMB_CONFIG
 * constant in wp-config.php (or config/application.php).
 *
 * Each module takes true, false, or an array of its options. A constant or an environment variable named
 * COMB_<MODULE> (COMB_FEEDS=true) switches one module over this file, and COMB_DISABLED=true switches the package off.
 * An unknown key is an error: nothing is turned off until it is fixed, and Site Health says why.
 *
 * On a multisite network, 'sites' => [2 => ['comments' => true]] overrides the entries for one site.
 */

return [
    'enabled' => true,

    // On by default: nothing known breaks, and the colour scheme of Pollora (last entry).

    // The /random/ redirect of WordPress 7.2 (a public URL that queries the database on every visit, never cached).
    'random_content' => true,

    // Shortlink, REST discovery links and headers, comments and extra feed links, X-Redirect-By.
    'head_links' => true,

    // The emoji detection script and styles: 'front' on the site, 'admin' in the administration.
    'emoji' => ['front' => true, 'admin' => false],

    // Pingbacks a post sends to the site itself.
    'self_pings' => true,

    // Off by default: turn them on when the site does not need what they remove.

    // RSS, RDF and Atom feeds answer a 404; the feed links go.
    'feeds' => false,

    // The site can no longer be embedded elsewhere (/embed/, oEmbed discovery). It can still embed others.
    'embeds' => false,

    // Pingbacks and trackbacks: sent ('outgoing'), received ('incoming'), and enclosure checks ('enclosures').
    'pings' => false,

    // Comments closed ('close') and out of the administration ('hide_ui'), except on the content types of 'keep'.
    // For example: 'comments' => ['close' => true, 'hide_ui' => true, 'keep' => ['product']],
    'comments' => false,

    // /?s=terms moves to /search/terms/ (301).
    'nice_search' => false,

    // The administration: the Events and News widget and the welcome panel ('dashboard'), the footer text and version
    // ('footer'), the assets WordPress 7.2 prefetches ('prefetch'), the Post via email settings ('post_by_email'), the WordPress menu of the admin bar ('wp_logo'), the first entry of the Tools menu ('available_tools'),
    // and, off unless you ask, the admin bar on the site ('admin_bar'). The Heartbeat is not touched.
    'admin' => false,

    // The side menu of the administration, with fewer entries. The post types are gathered into one entry ('content',
    // named by 'content_label'; media stay apart). 'content_exclude' => ['product'] keeps some apart, 'content_only' =>
    // ['post', 'page'] names the ones to gather, 'groups' gathers any entries, 'labels' gives a label its text by locale.
    // Three options work on their own: 'hide' takes entries off the menu (['tools.php', 'options-general.php>options-discussion.php'];
    // a comfort, the screens stay reachable by their address), 'order' lists the top-level entries to show first, 'rename' gives
    // an entry a new text (['edit-comments.php' => 'Feedback']), translated through 'labels'.
    // 'shop' gathers the entries of WooCommerce and its extensions into one entry named by 'shop_label' ('Shop', shown as
    // 'Boutique' in French): 'group' keeps the rest of the menu, 'immersive' shows only the shop inside it, under a link back
    // to the dashboard. 'shop_include' and 'shop_exclude' adjust it. For example: 'menu' => ['shop' => 'immersive'],
    // For example: 'menu' => ['groups' => ['Admin' => ['users.php', 'plugins.php']], 'labels' => ['Admin' => ['fr' => 'Administration']]],
    // 'site_header' and 'user_card' (on) put the name of the site at the top of the menu and the avatar, name and role of the user at the bottom, with the profile and log out in a box that opens on hover; both show from 961 pixels wide, and the admin bar keeps the site name and the account below it. The filter comb_account_actions adds actions to the box.
    'menu' => false,

    // The notices plugins print above every screen of the administration, gathered into a notification hub by a small
    // script (nothing changes without JavaScript): a bell in the admin bar, counting the notices you have not seen
    // yet, opens a drawer on the right of the screen, with an icon for the severity of each notice. Errors, the
    // notices of the settings API and the success notices after an action stay in place. Fewer than 'threshold'
    // notices stay where they are. 'title' names the hub, 'empty' its empty drawer, 'labels' gives their text by locale.
    // For example: 'notices' => ['threshold' => 3, 'title' => 'Alerts', 'labels' => ['Alerts' => ['fr' => 'Alertes']]],
    'notices' => false,

    // The lists of the administration, in pure CSS: the ID of the post first among the row actions ('row_ids'), row actions always visible ('row_actions', off: they show on hover as in WordPress), the Save bar of the settings
    // screens stuck to the bottom ('sticky_save'), the header row stuck under the admin bar
    // ('sticky_header'), on once the module is; and the density of the rows ('density': 'comfortable' or 'compact').
    // For example: 'lists' => ['density' => 'compact', 'sticky_save' => false],
    'lists' => false,

    // Default Screen Options, for the accounts that have not set their own (a value the user saved always wins):
    // items per page ('per_page', 0 leaves WordPress alone), columns ('hidden_columns') and meta boxes ('hidden_meta_boxes') hidden by default.
    // For example: 'screen' => ['per_page' => 50, 'hidden_columns' => ['author', 'tags', 'comments'], 'hidden_meta_boxes' => ['postcustom']],
    'screen' => false,

    // Four widgets for the dashboard, in the look of the cards: quick actions ('quick_actions'), pending updates
    // ('updates', 'updates_shown' of them listed), server health ('server_health', administrators only) and content counts ('content'),
    // and the titles of the boxes of the dashboard one size ('style'). They move and hide from Screen Options like the others.
    // The texts come in seven languages; 'labels' gives the text to show in a locale. For example: 'dashboard' => ['server_health' => false],
    'dashboard' => false,

    // A lighter look for the administration: one thin border, one radius ('cards', the custom property --comb-radius
    // sets it) for the boxes, cards and tables, the Add button next to a title filled with the accent ('primary_actions'), Screen Options and Help as two icons ('screen_links'), the rows of the lists at one height with a thin line, no zebra and a faint accent under the pointer ('table_rows'), the content on a white panel with a rounded corner against the menu ('content_panel'), the filters above a list as tabs ('filter_tabs'), and the states after a title in the lists as small pills ('status_pills'). 'menu_width' widens the menu, in pixels, 240 by default as in the site editor (160 is the width of WordPress, and nothing is changed for it; the menu keeps its own width on small screens). 'folded_width' sets the width of the folded menu, 64 by default (36 or less is the rail of WordPress).
    // Both are on once the module is. For example: 'polish' => ['status_pills' => false],
    'polish' => false,

    // The Pollora colour scheme of the administration. It is the scheme of every user who never picked another
    // ('default'); a user who picks "Default" in their profile keeps it. 'default' => false only adds it to the picker.
    // To keep the colours of WordPress: 'scheme' => false.
    'scheme' => true,
];
