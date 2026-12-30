<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Settings;

use Pollora\Comb\Domain\Exception\InvalidSettingsException;
use Pollora\Comb\Domain\Module\ModuleKey;

/**
 * Turns the raw configuration into {@see Settings}, refusing what it does not understand.
 *
 * From the strongest to the weakest, a module is decided by:
 *
 * 1. the general kill switch (`COMB_DISABLED`), which turns everything off;
 * 2. its own switch (`COMB_<MODULE>`, a constant or an environment variable), on or off;
 * 3. the configuration array, where `sites[<id>]` overrides the shared entries on a multisite network;
 * 4. the package default.
 *
 * Every key is checked: a misspelt module or option is an error, never a setting that does nothing in silence.
 */
final class SettingsResolver
{
    private const string ENABLED = 'enabled';

    private const string SITES = 'sites';

    /**
     * @param  array<mixed>  $config  the configuration array, as written
     * @param  int  $siteId  the site being served, for the `sites` overrides
     * @param  array<string, bool>  $switches  the module switches that are set, keyed by module key
     * @param  bool  $disabled  whether the kill switch is on
     *
     * @throws InvalidSettingsException when a key is unknown or a value has the wrong type
     */
    public static function resolve(array $config, int $siteId = 1, array $switches = [], bool $disabled = false): Settings
    {
        $config = self::forSite($config, $siteId);
        $enabled = true;
        $modules = [];

        foreach ($config as $key => $value) {
            $key = (string) $key;

            if ($key === self::ENABLED) {
                $enabled = self::bool($value, self::ENABLED);

                continue;
            }

            $module = ModuleKey::tryFrom($key) ?? throw InvalidSettingsException::unknownKey($key);
            $modules[$module->value] = self::module($module, $value);
        }

        foreach ($switches as $key => $on) {
            $module = ModuleKey::tryFrom($key) ?? throw InvalidSettingsException::unknownKey($key);
            $modules[$module->value] = ($modules[$module->value] ?? ModuleSettings::defaults($module))->switched($on);
        }

        return Settings::of($enabled && ! $disabled, ...array_values($modules));
    }

    /**
     * The shared entries, overridden by those of `sites[$siteId]`.
     *
     * @param  array<mixed>  $config
     * @return array<mixed>
     */
    private static function forSite(array $config, int $siteId): array
    {
        $sites = $config[self::SITES] ?? [];
        unset($config[self::SITES]);

        if (! is_array($sites)) {
            throw InvalidSettingsException::invalid(self::SITES, 'an array of settings keyed by site ID');
        }

        $site = $sites[$siteId] ?? [];

        if (! is_array($site)) {
            throw InvalidSettingsException::invalid(self::SITES.'.'.$siteId, 'an array');
        }

        if (array_key_exists(self::SITES, $site)) {
            throw InvalidSettingsException::unknownKey(self::SITES.'.'.$siteId.'.'.self::SITES);
        }

        return [...$config, ...$site];
    }

    /**
     * One module entry: `true`, `false`, or an array of options (with an optional `enabled`).
     */
    private static function module(ModuleKey $module, mixed $value): ModuleSettings
    {
        $settings = ModuleSettings::defaults($module);

        if (is_bool($value)) {
            return $settings->switched($value);
        }

        if (! is_array($value)) {
            throw InvalidSettingsException::invalid($module->value, 'true, false or an array of options');
        }

        $options = $settings->options;
        $enabled = true;

        foreach ($value as $option => $optionValue) {
            $option = (string) $option;
            $path = $module->value.'.'.$option;

            if ($option === self::ENABLED) {
                $enabled = self::bool($optionValue, $path);

                continue;
            }

            if (! array_key_exists($option, $options)) {
                throw InvalidSettingsException::unknownKey($path);
            }

            $choices = $module->choices($option);

            $options[$option] = match (true) {
                is_bool($options[$option]) => self::bool($optionValue, $path),
                $module->isIntOption($option) => self::int($optionValue, $path),
                $choices !== null => self::choice($optionValue, $choices, $path),
                is_string($options[$option]) => self::text($optionValue, $path),
                $module->isLabelsOption($option) => self::labels($optionValue, $path),
                $module->isGroupsOption($option) => self::groups($optionValue, $path),
                $module->isMapOption($option) => self::map($optionValue, $path),
                default => self::strings($optionValue, $path),
            };
        }

        return new ModuleSettings($module, $enabled, $options);
    }

    private static function bool(mixed $value, string $path): bool
    {
        if (! is_bool($value)) {
            throw InvalidSettingsException::invalid($path, 'true or false');
        }

        return $value;
    }

    private static function int(mixed $value, string $path): int
    {
        if (! is_int($value) || $value < 0) {
            throw InvalidSettingsException::invalid($path, 'a whole number, zero or more');
        }

        return $value;
    }

    private static function text(mixed $value, string $path): string
    {
        if (! is_string($value) || $value === '') {
            throw InvalidSettingsException::invalid($path, 'a non-empty string');
        }

        return $value;
    }

    /**
     * Labels, each with the text it shows for each locale.
     *
     * @return array<string, array<string, string>>
     */
    private static function labels(mixed $value, string $path): array
    {
        $expected = 'an array of labels, each with its text by locale (\'fr_FR\' => \'Contenus\')';

        if (! is_array($value)) {
            throw InvalidSettingsException::invalid($path, $expected);
        }

        $labels = [];

        foreach ($value as $label => $texts) {
            if (! is_string($label) || $label === '' || ! is_array($texts)) {
                throw InvalidSettingsException::invalid($path, $expected);
            }

            foreach ($texts as $locale => $text) {
                if (! is_string($locale) || $locale === '' || ! is_string($text) || $text === '') {
                    throw InvalidSettingsException::invalid($path.'.'.$label, $expected);
                }

                $labels[$label][$locale] = $text;
            }
        }

        return $labels;
    }

    /**
     * One of the values a choice option accepts.
     *
     * @param  list<string>  $allowed
     */
    private static function choice(mixed $value, array $allowed, string $path): string
    {
        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            throw InvalidSettingsException::invalid($path, 'one of '.implode(', ', $allowed));
        }

        return $value;
    }

    /**
     * Group labels, each with the list of strings it gathers.
     *
     * @return array<string, list<string>>
     */
    private static function groups(mixed $value, string $path): array
    {
        if (! is_array($value)) {
            throw InvalidSettingsException::invalid($path, 'an array of group labels, each with a list of strings');
        }

        $groups = [];

        foreach ($value as $label => $items) {
            if (! is_string($label) || $label === '') {
                throw InvalidSettingsException::invalid($path, 'an array of group labels, each with a list of strings');
            }

            $groups[$label] = self::strings($items, $path.'.'.$label);
        }

        return $groups;
    }

    /**
     * Keys, each with a text.
     *
     * @return array<string, string>
     */
    private static function map(mixed $value, string $path): array
    {
        $expected = 'an array of keys, each with a non-empty string (\'edit-comments.php\' => \'Feedback\')';

        if (! is_array($value)) {
            throw InvalidSettingsException::invalid($path, $expected);
        }

        $map = [];

        foreach ($value as $key => $text) {
            if (! is_string($key) || $key === '' || ! is_string($text) || $text === '') {
                throw InvalidSettingsException::invalid($path, $expected);
            }

            $map[$key] = $text;
        }

        return $map;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value, string $path): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidSettingsException::invalid($path, 'a list of strings');
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item) || $item === '') {
                throw InvalidSettingsException::invalid($path, 'a list of strings');
            }

            $strings[] = $item;
        }

        return $strings;
    }
}
