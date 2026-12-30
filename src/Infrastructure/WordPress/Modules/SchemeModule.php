<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Scheme\SchemeChoice;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * The Pollora colour scheme of the administration: a dark violet admin bar and side menu, the pink-to-orange
 * gradient of pollora.dev for the primary buttons, the pink for the current entry and focus rings, the coral for links, a warm grey page under the dark text of core.
 *
 * The scheme is registered like a core one, so it shows in the picker of the profile screen (Users > Profile) with its
 * four swatches, the live preview works, and it goes through the same custom properties (`--wp-admin-theme-color` and
 * its darker steps), so the editor and the buttons follow. Its stylesheet is the one WordPress compiles for its own
 * schemes, built with the palette of the brand (`resources/scheme`); it is served by an Ajax action, because the
 * package sits in `vendor/`, out of the reach of the browser, and cached for a year under a version taken from the file.
 *
 * Options:
 *
 * - `default` (on): the scheme is the one of every user who never picked another. WordPress stores "Default" for each
 *   user when the account is created, so a user who picks "Default" in the picker after the module is on is
 *   remembered (a user meta) and keeps it. Off, the scheme is only one more choice in the picker.
 *
 * On by default, unlike the other modules of the administration, because the point of the package is that it looks like
 * Pollora; a user changes it in their profile, or the site turns the module off.
 */
final class SchemeModule implements Module
{
    /** The key of the scheme: the `admin_color` of a user, and the suffix of the body class. */
    public const string SCHEME = 'pollora';

    /** The Ajax action that serves the stylesheet. */
    public const string ACTION = 'comb_scheme';

    /** The user meta that remembers a user who picked the core default. */
    public const string PICKED = 'comb_scheme_picked_core_default';

    public function key(): ModuleKey
    {
        return ModuleKey::Scheme;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        $hooks->addAction('admin_init', self::registerScheme(...), 10, 0);
        $hooks->addAction('wp_ajax_'.self::ACTION, self::serve(...), 10, 0);

        if (! $settings->flag('default')) {
            return;
        }

        $hooks->addFilter('get_user_option_admin_color', self::choose(...), 10, 3);
        $hooks->addAction('personal_options_update', self::rememberProfile(...), 10, 1);
        $hooks->addAction('edit_user_profile_update', self::rememberProfile(...), 10, 1);
        $hooks->addAction('wp_ajax_save-user-color-scheme', self::rememberAjax(...), 0, 0);
    }

    /**
     * Registers the scheme with WordPress: its name, the stylesheet, the four swatches of the picker, and the colours
     * of the menu icons (normal, hovered, current).
     */
    public static function registerScheme(): void
    {
        wp_admin_css_color(
            self::SCHEME,
            'Pollora',
            self::url(),
            self::swatches(),
            self::iconColors(),
        );
    }

    /**
     * The swatches of the picker, from the darkest: the ink of the bar, the pink, the coral, the amber.
     *
     * @return list<string>
     */
    public static function swatches(): array
    {
        return ['#1d142a', '#cb0060', '#cf3d0b', '#feb017'];
    }

    /**
     * The colours of the menu icons that are drawn as SVG: at rest, hovered, and for the current entry.
     *
     * @return array{base: string, focus: string, current: string}
     */
    public static function iconColors(): array
    {
        return ['base' => '#cfc6dc', 'focus' => '#ff9479', 'current' => '#ffffff'];
    }

    /**
     * The address of the stylesheet, versioned by the date of the file in `v`, since core sets `ver` itself and would
     * overwrite it, so that a new build is fetched through the year of cache.
     */
    public static function url(): string
    {
        return admin_url('admin-ajax.php?action='.self::ACTION.'&v='.self::version());
    }

    /**
     * The version of the stylesheet: the date of the file.
     */
    public static function version(): string
    {
        $time = @filemtime(self::file());

        return $time === false ? '1' : (string) $time;
    }

    /**
     * The stylesheet, or an empty string when the file is missing.
     */
    public static function css(): string
    {
        $css = @file_get_contents(self::file());

        return $css === false ? '' : $css;
    }

    /**
     * Answers the Ajax action with the stylesheet, cached for a year: the address changes with the file.
     */
    public static function serve(): never
    {
        $css = self::css();

        if ($css === '') {
            status_header(404);
            exit;
        }

        header_remove('Pragma');
        header('Content-Type: text/css; charset=UTF-8');
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Expires: '.gmdate('D, d M Y H:i:s', time() + 31536000).' GMT');
        header('X-Content-Type-Options: nosniff');

        echo $css; // A stylesheet shipped with the package, not input.
        exit;
    }

    /**
     * Gives the scheme to the user who has none, or has the core default without having picked it.
     *
     * @param  mixed  $value  the scheme stored for the user
     * @param  mixed  $option  the option name
     * @param  mixed  $user  the user the option is read for
     */
    public static function choose(mixed $value, mixed $option = null, mixed $user = null): mixed
    {
        $schemes = $GLOBALS['_wp_admin_css_colors'] ?? null;

        // `get_user_option()` answers false for a user who has none.
        $stored = $value === false || $value === null ? '' : $value;

        if (! is_array($schemes) || ! isset($schemes[self::SCHEME]) || ! is_string($stored)) {
            return $value;
        }

        $picked = $user instanceof \WP_User && get_user_meta($user->ID, self::PICKED, true) === '1';

        return SchemeChoice::resolve($stored, self::coreDefault($schemes), self::SCHEME, $picked);
    }

    /**
     * Remembers who picks the core default in the profile form. Runs after core checked the nonce and the right to edit.
     *
     * @param  mixed  $userId  the user whose profile is saved
     */
    public static function rememberProfile(mixed $userId): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification -- core verified the nonce before this action.
        $chosen = $_POST['admin_color'] ?? null;

        if (is_int($userId) && $userId > 0 && is_string($chosen)) {
            self::remember($userId, sanitize_key(wp_unslash($chosen)));
        }
    }

    /**
     * Remembers who picks the core default in the picker, which saves through Ajax as soon as an option is clicked.
     */
    public static function rememberAjax(): void
    {
        $chosen = $_POST['color_scheme'] ?? null;

        $userId = get_current_user_id();

        if ($userId > 0 && is_string($chosen) && check_ajax_referer('save-color-scheme', 'nonce', false) !== false) {
            self::remember($userId, sanitize_key(wp_unslash($chosen)));
        }
    }

    /**
     * @param  int<1, max>  $userId
     */
    private static function remember(int $userId, string $scheme): void
    {
        if ($scheme === self::coreDefault($GLOBALS['_wp_admin_css_colors'] ?? null)) {
            update_user_meta($userId, self::PICKED, '1');

            return;
        }

        delete_user_meta($userId, self::PICKED);
    }

    /**
     * The scheme core stores for a new user: Modern since WordPress 7.0, Fresh before.
     */
    private static function coreDefault(mixed $schemes): string
    {
        return is_array($schemes) && isset($schemes['modern']) ? 'modern' : 'fresh';
    }

    private static function file(): string
    {
        return dirname(__DIR__, 4).'/resources/scheme/pollora.css';
    }
}
