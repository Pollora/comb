<?php

declare(strict_types=1);

namespace Pollora\Comb;

use Pollora\Comb\Infrastructure\WpCli\CombCommand;
use WP_CLI;

/**
 * Boots the package from Composer's `autoload.files`: requiring the package is all it takes, on a classic WordPress,
 * on Bedrock and on Pollora alike.
 *
 * The one class that touches the hook system directly: Composer's autoloader is loaded from `wp-config.php`, before
 * WordPress defines `add_action()`.
 *
 * @internal
 */
final class Bootstrap
{
    /**
     * The first action `wp-settings.php` fires: the configuration constants exist, the core filters are in place,
     * and no plugin has loaded yet. On Pollora the REST API is answered before the service providers boot, so this is
     * also the only hook early enough there.
     */
    private const string HOOK = 'muplugins_loaded';

    public static function schedule(): void
    {
        self::registerCommand();

        if (! function_exists('add_action')) {
            self::preregister();

            return;
        }

        if (function_exists('did_action') && did_action(self::HOOK) > 0) {
            Comb::boot();

            return;
        }

        add_action(self::HOOK, [Comb::class, 'boot'], 0, 0);
    }

    /**
     * Seeds the boot into the hook array WordPress builds its hooks from (`WP_Hook::build_preinitialized_hooks()`).
     */
    private static function preregister(): void
    {
        $filters = $GLOBALS['wp_filter'] ?? null;
        $filters = is_array($filters) ? $filters : [];
        $priorities = $filters[self::HOOK] ?? null;
        $priorities = is_array($priorities) ? $priorities : [];
        $callbacks = $priorities[0] ?? null;
        $callbacks = is_array($callbacks) ? $callbacks : [];

        $callbacks[] = ['function' => [Comb::class, 'boot'], 'accepted_args' => 0];
        $priorities[0] = $callbacks;
        $filters[self::HOOK] = $priorities;

        $GLOBALS['wp_filter'] = $filters;
    }

    /**
     * Declares `wp comb` when the process is WP-CLI.
     */
    private static function registerCommand(): void
    {
        if (defined('WP_CLI') && WP_CLI === true && class_exists(WP_CLI::class)) {
            WP_CLI::add_command('comb', CombCommand::class);
        }
    }
}
