<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\Config;

use Pollora\Comb\Domain\Exception\InvalidSettingsException;

/**
 * Reads the on/off switches: a constant first (wp-config.php, or Bedrock's `Config::define()`), then the environment.
 *
 * A constant defined as null, which is what Bedrock's `Config::define('X', env('X'))` gives for a variable that is not
 * set, counts as unset; so does an empty string, so that `COMB_FEEDS=` in a `.env` template changes nothing.
 *
 * @internal
 */
final class Switches
{
    /**
     * The value of the switch, null when it is not set.
     *
     * @throws InvalidSettingsException when it is set to something that is neither true nor false
     */
    public static function read(string $name): ?bool
    {
        $value = defined($name) ? constant($name) : ($_ENV[$name] ?? $_SERVER[$name] ?? self::environment($name));

        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $text = is_scalar($value) ? strtolower(trim((string) $value)) : get_debug_type($value);

        return match ($text) {
            'true', '1', 'on', 'yes' => true,
            'false', '0', 'off', 'no' => false,
            default => throw InvalidSettingsException::unreadableSwitch($name, $text),
        };
    }

    /**
     * The variable as the process environment holds it, null when it is not there.
     */
    private static function environment(string $name): ?string
    {
        $value = getenv($name);

        return is_string($value) ? $value : null;
    }
}
