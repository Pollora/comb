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
     * @param  array<string, int|bool|string|list<string>|array<string, list<string>>|array<string, string>|array<string, array<string, string>>>  $options  every option of the module, defaults included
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
     * The same settings, with one option set.
     */
    public function with(string $option, mixed $value): self
    {
        /** @var array<string, int|bool|string|list<string>|array<string, list<string>>|array<string, string>|array<string, array<string, string>>> $options */
        $options = [...$this->options, $option => $value];

        return new self($this->key, $this->enabled, $options);
    }

    /**
     * The value of a boolean option; false for an option the module does not have.
     */
    public function flag(string $option): bool
    {
        return ($this->options[$option] ?? false) === true;
    }

    /**
     * The value of a whole-number option; zero for an option the module does not have.
     */
    public function int(string $option): int
    {
        $value = $this->options[$option] ?? 0;

        return is_int($value) ? $value : 0;
    }

    /**
     * The value of a text option; empty for an option the module does not have.
     */
    public function string(string $option): string
    {
        $value = $this->options[$option] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * The value of a labels option: for a label, the text it shows in each locale; empty for an option the module
     * does not have.
     *
     * @return array<string, array<string, string>>
     */
    public function labels(string $option): array
    {
        $value = $this->options[$option] ?? [];
        $labels = [];

        foreach (is_array($value) ? $value : [] as $label => $texts) {
            if (! is_string($label) || ! is_array($texts)) {
                continue;
            }

            foreach ($texts as $locale => $text) {
                if (is_string($locale) && is_string($text)) {
                    $labels[$label][$locale] = $text;
                }
            }
        }

        return $labels;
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

    /**
     * The value of a map option: keys, each with a text; empty for an option the module does not have.
     *
     * @return array<string, string>
     */
    public function map(string $option): array
    {
        $value = $this->options[$option] ?? [];
        $map = [];

        foreach (is_array($value) ? $value : [] as $key => $text) {
            if (is_string($key) && is_string($text)) {
                $map[$key] = $text;
            }
        }

        return $map;
    }
}
