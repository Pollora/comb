# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package follows [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- The administration is laid out correctly on a right-to-left site: the content margin, the fly-out menus, the rounded corners and the corner that ties the menu to the content now follow the reading direction instead of assuming left-to-right. The selector of the corner under `.rtl` never matched, and now does.
- In the top bar, the label and the icon of an entry keep their colour on hover, where the colour scheme painted them with its focus colour (`polish` module).

## 0.4.0 - 2026-12-30

### Changed

- The `scheme` module is **on by default**: the administration takes the Pollora colours for every user who never picked a colour scheme. `'scheme' => false` keeps the colours WordPress gives it.
- The `content` option of the `menu` module is on once the module is: the post types are gathered into one entry, media stay apart. `'content' => false` keeps the menu of WordPress with the `groups` alone, as in 0.3.0.
- The description of the package: Comb tidies WordPress and makes its administration easier to use, two axes (the cleanup and the experience), and says what it leaves to Hornet and Portcullis.

### Added

- The `scheme` module (**on by default**): the Pollora colour scheme of the administration (a dark violet admin bar and side menu, the pink-to-orange gradient of pollora.dev, as the site draws it, for the primary buttons (deepened on hover, a light shadow under the text), pink for the current entry and focus rings, coral for links, amber bubbles, a warm grey page), registered like a core scheme so it shows in the profile picker and previews live. Contrast of every pair of colours is audited (`resources/scheme/build.mjs --audit`): 4.5:1 for text, 3:1 for focus rings. Option `default` (on) makes it the scheme of every user who never picked another, and remembers a user who picks WordPress's own default afterwards; off, it is one more choice in the picker.
- The `shop` option of the `menu` module (`'off'`, `'group'` or `'immersive'`): the entries WooCommerce and its extensions add are gathered into one entry (`shop_label`, translated; `shop_include` and `shop_exclude` adjust what is gathered). `'immersive'` makes it a section: inside the shop the side menu shows only the shop, under a link back to the dashboard.
- The `hide`, `order` and `rename` options of the `menu` module, which work with `content` and `groups` on or off: entries and screens (`'parent>child'`) taken off the side menu (a comfort, not an access control), top-level entries put first in a given order with the separators kept tidy, and entries renamed with a text `labels` can translate, their counter kept.
- The `notices` module (off by default): the notices plugins print above every screen of the administration gathered into a notification hub, a bell in the admin bar that opens a drawer on the right of the screen, with a small script printed in the footer of the administration (nothing changes without JavaScript). Each notice gets an icon for its severity; the bell counts the notices not seen yet (remembered in the browser); an empty drawer says so; errors, the notices of the settings API and the success notices after an action stay in place; notices added later by a script are gathered too. Options: `threshold` (`1`, the number of notices from which they are gathered), `title`, `empty` and `labels` (their text by locale).
- The `lists` module (off by default), in pure CSS: the ID of the post first among the row actions in every list of posts (`row_ids`), row actions always visible (`row_actions`, off by default), the Save bar of the classic settings screens stuck to the bottom (`sticky_save`), the header row of the list tables stuck under the admin bar (`sticky_header`), and a `density` option (`'comfortable'` or `'compact'`) for the rows.
- The `polish` module (off by default): `cards` gives the boxes, cards and tables of the administration one thin border, one corner radius (`--comb-radius`) and no shadow; `primary_actions` fills the Add button next to a screen title with the accent of the colour scheme; `screen_links` turns the Screen Options and Help tabs into two small icons; `status_pills` shows the states after a title in the lists (Draft, Pending, Scheduled, Private...) as small pills.
- The `screen` module (off by default): default Screen Options for the administration, never over a value the user saved. Option `per_page` (50, 0 leaves WordPress alone) sets the items per page of the list tables; `hidden_columns` and `hidden_meta_boxes` hide columns and meta boxes by default.
- The `dashboard` module (off by default): four widgets in the look of the cards (quick actions, pending updates, server health, content counts) and the titles of the boxes of the dashboard at one size.
- The `site_header` and `user_card` options of the `menu` module (on): the name of the site and the fold button in the admin bar above the menu, which shares its width, and a card pinned at the bottom of the menu with the avatar, name and role of the user and a box that opens on hover (profile, log out), the account entry of the admin bar going; the folded menu keeps both. Screens 961 pixels wide and more. The `comb_account_actions` filter adds entries to the box.
- The `menu_width` option (`240`) and the `folded_width` option (`64`) of the `polish` module: the width of the side menu and of the folded menu; and the options `table_rows`, `content_panel` and `filter_tabs` (the lists with one row height and a thin line, the content on a white panel with a rounded corner tied to the bar and the menu by a 12 pixel corner of the menu colour, the filters above a list as tabs).
- The sub-menus of the side menu, folded or not, and of the admin bar share one look (rounded, a soft shadow, a plain hover; the bar's sub-menu flat against its parent, the side one flat against the menu).
- The Site Editor takes the colour of the admin bar and the menu behind its content, from the colour scheme of the user.

### Fixed

- A group of the `menu` module stays open on the React screens of WooCommerce (Analytics, Customers), which mark their own row as current once loaded.
- The fixed header of WooCommerce (its activity panel) sits under the taller admin bar, not behind it.
- The items of the admin bar stay inside the bar, their sub-menus open under them, and there are four pixels between them.
- The folded menu has no arrow, no white bar on the side of an item or of a fly-out title, and a fly-out with the same entries as the open menu.

## 0.3.0 - 2026-12-28

### Added

- The `menu` module (off by default): the post types gathered into one entry of the side menu of the administration (`content`, `content_label`, `content_exclude`, `content_only`; media stay apart), and any entries gathered into groups (`groups`), with all their screens kept, their icon, and the current group open in place. `labels` gives a label its text in each locale.
- The `wp_logo` option of the `admin` module (on): the WordPress menu of the admin bar goes.
- The `available_tools` option (on): the "Available Tools" entry of the Tools menu goes; `'available_tools' => false` brings it back.

## 0.2.0 - 2026-12-17

### Added

- The `admin` module (off by default): the Events and News widget and the welcome panel, the admin footer text and version, the assets WordPress 7.2 prefetches, the Post via email settings, and, with `admin_bar`, the admin bar on the site.

## 0.1.1 - 2026-12-14

### Fixed

- The description of the `random_content` module: the released WordPress 7.2 does not sort the posts table on each `/random/` visit. No change in behaviour.

## 0.1.0 - 2026-12-14

### Added

- Nine modules that turn WordPress features off: `random_content`, `head_links`, `emoji` and `self_pings` on by default; `feeds`, `embeds`, `pings`, `comments` and `nice_search` on demand.
- Configuration from `COMB_CONFIG` or `config('pollora.comb')`, per-site overrides, `COMB_<MODULE>` switches and the `COMB_DISABLED` kill switch.
- A single flush of the rewrite rules when a module that changes them is turned on or off.
- Site Health test and section, `wp comb status`, a `pollora:doctor` line and `Comb::isActive()`.
