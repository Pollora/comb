<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Settings;

use Pollora\Comb\Domain\Module\ModuleKey;

/**
 * The whole configuration, once read and checked: the general switch and the settings of every module.
 */
final readonly class Settings
{
    /**
     * @param  array<string, ModuleSettings>  $modules  keyed by module key, one entry per module
     */
    private function __construct(
        public bool $enabled,
        private array $modules,
    ) {}

    /**
     * Settings built from the given module settings; the modules left out keep their defaults.
     */
    public static function of(bool $enabled, ModuleSettings ...$modules): self
    {
        $all = [];

        foreach (ModuleKey::cases() as $key) {
            $all[$key->value] = ModuleSettings::defaults($key);
        }

        foreach ($modules as $module) {
            $all[$module->key->value] = $module;
        }

        return new self($enabled, $all);
    }

    /**
     * The package defaults: what runs when nothing is configured.
     */
    public static function defaults(): self
    {
        return self::of(true);
    }

    public function module(ModuleKey $key): ModuleSettings
    {
        return $this->modules[$key->value] ?? ModuleSettings::defaults($key);
    }

    /**
     * The modules that are to run: none when the package is switched off.
     *
     * @return list<ModuleKey>
     */
    public function enabledModules(): array
    {
        if (! $this->enabled) {
            return [];
        }

        return array_values(array_filter(ModuleKey::cases(), fn (ModuleKey $key): bool => $this->module($key)->enabled));
    }
}
