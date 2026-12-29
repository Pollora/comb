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

    // On by default: nothing known breaks.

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

    // The side menu of the administration, with entries gathered into groups (a label, the slugs it gathers).
    // For example: 'menu' => ['groups' => ['Content' => ['edit.php', 'edit.php?post_type=page', 'upload.php']]],
    'menu' => false,

    // The lists of the administration, in pure CSS: row actions always visible ('row_actions'), the Save bar of the settings
    // screens stuck to the bottom ('sticky_save'), the header row and bulk actions bar stuck under the admin bar
    // ('sticky_header'), all on once the module is; and the density of the rows ('density': 'comfortable' or 'compact').
    // For example: 'lists' => ['density' => 'compact', 'sticky_save' => false],
    'lists' => false,
];
