<?php

declare(strict_types=1);

namespace Pollora\Comb;

use Pollora\Comb\Application\Booter;
use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Application\RewriteSync;
use Pollora\Comb\Domain\Exception\InvalidSettingsException;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\Settings;
use Pollora\Comb\Infrastructure\Config\SettingsLoader;
use Pollora\Comb\Infrastructure\Pollora\PolloraHookRegistrar;
use Pollora\Comb\Infrastructure\WordPress\DefaultModules;
use Pollora\Comb\Infrastructure\WordPress\SiteHealth;
use Pollora\Comb\Infrastructure\WordPress\WordPressHookRegistrar;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;

/**
 * The entry point of the package, and what other code may ask it.
 *
 * Requiring the package is enough: {@see Bootstrap} boots it on `muplugins_loaded`, before any plugin loads. Another
 * package (pollora/hornet, for one) can then ask whether a module runs, without reading the configuration:
 *
 *     if (class_exists(\Pollora\Comb\Comb::class) && \Pollora\Comb\Comb::isActive('random_content')) { … }
 */
final class Comb
{
    private static ?BootReport $report = null;

    /**
     * Reads the configuration and registers the modules it turns on, once per request.
     *
     * A configuration that cannot be read changes nothing on the site: the reason is shown by `wp comb status`, Site
     * Health and `pollora:doctor`.
     *
     * @param  Settings|null  $settings  the settings to apply; read from the host when null
     * @param  HookRegistrar|null  $hooks  where the hooks go; Pollora's hook layer when available, WordPress's otherwise
     * @param  list<Module>|null  $modules  the modules to consider; all of them when null
     */
    public static function boot(?Settings $settings = null, ?HookRegistrar $hooks = null, ?array $modules = null): void
    {
        if (self::$report instanceof BootReport) {
            return;
        }

        $hooks ??= PolloraHookRegistrar::isAvailable() ? new PolloraHookRegistrar : new WordPressHookRegistrar;
        SiteHealth::register($hooks);

        try {
            $settings ??= SettingsLoader::load(function_exists('get_current_blog_id') ? get_current_blog_id() : 1);
        } catch (InvalidSettingsException $invalidSettingsException) {
            self::$report = BootReport::failed($invalidSettingsException->getMessage());

            return;
        }

        $report = (new Booter($modules ?? DefaultModules::all()))->boot($settings, $hooks);
        $hooks->addAction('wp_loaded', static function () use ($report): void {
            (new RewriteSync(new WordPressRewriteRules))->sync($report);
        }, 10, 0);

        self::$report = $report;
    }

    /**
     * Whether the module runs on this request: false before the package booted, for a module turned off, not
     * supported by this WordPress, or unknown.
     *
     * @param  string  $module  a module key, such as `random_content`
     */
    public static function isActive(string $module): bool
    {
        $key = ModuleKey::tryFrom($module);

        return $key instanceof ModuleKey && self::$report instanceof BootReport && self::$report->isActive($key);
    }

    /**
     * What the boot did, null before it ran.
     *
     * @internal
     */
    public static function report(): ?BootReport
    {
        return self::$report;
    }

    /**
     * Forgets the boot, so that the next {@see self::boot()} runs again.
     *
     * @internal for the tests
     */
    public static function reset(): void
    {
        self::$report = null;
    }
}
