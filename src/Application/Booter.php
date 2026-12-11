<?php

declare(strict_types=1);

namespace Pollora\Comb\Application;

use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Domain\Settings\Settings;

/**
 * Registers the modules the settings turn on and this WordPress supports, and reports on every module.
 */
final readonly class Booter
{
    /**
     * @param  list<Module>  $modules  the modules the package implements
     */
    public function __construct(private array $modules) {}

    public function boot(Settings $settings, HookRegistrar $hooks): BootReport
    {
        $states = [];

        foreach ($this->modules as $module) {
            $key = $module->key();
            $moduleSettings = $settings->module($key);

            $states[$key->value] = match (true) {
                ! $settings->enabled => ModuleState::PackageOff,
                ! $moduleSettings->enabled => ModuleState::Off,
                ! $module->isSupported() => ModuleState::Unsupported,
                default => ModuleState::Active,
            };

            if ($states[$key->value] === ModuleState::Active) {
                $module->register($hooks, $moduleSettings);
            }
        }

        return BootReport::of($states);
    }
}
