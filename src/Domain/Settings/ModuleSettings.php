<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Settings;

use Pollora\Comb\Domain\Module\ModuleKey;

/**
 * What one module is told: whether it runs, and with which options.
 */
final readonly class ModuleSettings
{
    /**
     * @param  array<string, bool|list<string>>  $options  every option of the module, defaults included
     */
    public function __construct(
        public ModuleKey $key,
        public bool $enabled,
        public array $options,
    ) {}

    /**
     * The settings of a module that the configuration does not mention.
     */
    public static function defaults(ModuleKey $key): self
    {
        return new self($key, $key->enabledByDefault(), $key->defaultOptions());
    }

    /**
     * The same settings, switched on or off.
     */
    public function switched(bool $enabled): self
    {
        return new self($this->key, $enabled, $this->options);
    }

    /**
     * The value of a boolean option; false for an option the module does not have.
     */
    public function flag(string $option): bool
    {
        return ($this->options[$option] ?? false) === true;
    }

    /**
     * The value of a list option; empty for an option the module does not have.
     *
     * @return list<string>
     */
    public function list(string $option): array
    {
        $value = $this->options[$option] ?? [];

        return is_array($value) ? $value : [];
    }
}
