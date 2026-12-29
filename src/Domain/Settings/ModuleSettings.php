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
     * @param  array<string, bool|string|list<string>|array<string, list<string>>>  $options  every option of the module, defaults included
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
     * The value of a choice option; empty for an option the module does not have.
     */
    public function choice(string $option): string
    {
        $value = $this->options[$option] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * The value of a list option; empty for an option the module does not have.
     *
     * @return list<string>
     */
    public function list(string $option): array
    {
        $value = $this->options[$option] ?? [];

        return is_array($value) && array_is_list($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /**
     * The value of a groups option: group labels, each with the list of strings it gathers; empty for an option the
     * module does not have.
     *
     * @return array<string, list<string>>
     */
    public function groups(string $option): array
    {
        $value = $this->options[$option] ?? [];
        $groups = [];

        foreach (is_array($value) ? $value : [] as $label => $items) {
            if (is_string($label) && is_array($items) && array_is_list($items)) {
                $groups[$label] = array_values(array_filter($items, is_string(...)));
            }
        }

        return $groups;
    }
}
