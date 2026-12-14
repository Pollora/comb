<?php

declare(strict_types=1);

namespace Pollora\Comb\Application;

use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;

/**
 * What the boot did, module by module, or why it did nothing: what the status command, Site Health and the doctor
 * show.
 */
final readonly class BootReport
{
    /**
     * @param  array<string, ModuleState>  $states  keyed by module key, one entry per module
     * @param  string|null  $error  why nothing was applied, when the configuration could not be read
     */
    private function __construct(
        private array $states,
        public ?string $error = null,
    ) {}

    /**
     * @param  array<string, ModuleState>  $states  keyed by module key
     */
    public static function of(array $states): self
    {
        $all = [];

        foreach (ModuleKey::cases() as $key) {
            $all[$key->value] = $states[$key->value] ?? ModuleState::Unavailable;
        }

        return new self($all);
    }

    /**
     * Nothing was applied, because the configuration could not be read.
     */
    public static function failed(string $error): self
    {
        return new self(array_fill_keys(array_map(static fn (ModuleKey $key): string => $key->value, ModuleKey::cases()), ModuleState::PackageOff), $error);
    }

    public function state(ModuleKey $key): ModuleState
    {
        return $this->states[$key->value] ?? ModuleState::Unavailable;
    }

    /**
     * The modules that were registered.
     *
     * @return list<ModuleKey>
     */
    public function active(): array
    {
        return array_values(array_filter(ModuleKey::cases(), fn (ModuleKey $key): bool => $this->state($key) === ModuleState::Active));
    }

    public function isActive(ModuleKey $key): bool
    {
        return $this->state($key) === ModuleState::Active;
    }
}
