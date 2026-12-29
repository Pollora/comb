# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package follows [Semantic Versioning](https://semver.org/).

## Unreleased

### Added

- The `lists` module (off by default), in pure CSS: row actions always visible (`row_actions`), the Save bar of the classic settings screens stuck to the bottom (`sticky_save`), the header row and bulk actions bar of the list tables stuck under the admin bar (`sticky_header`), and a `density` option (`'comfortable'` or `'compact'`) for the rows.

## 0.3.0 - 2026-12-28

### Added

- The `menu` module (off by default): entries of the side menu of the administration gathered into groups, with all their screens kept and the current group open in place.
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
