<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\Config;

use Pollora\Comb\Domain\Exception\InvalidSettingsException;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\Settings;
use Pollora\Comb\Domain\Settings\SettingsResolver;
use Throwable;

/**
 * Finds the configuration, wherever the host keeps it, and resolves it.
 *
 * - `COMB_CONFIG`, a constant holding the configuration array (wp-config.php, Bedrock's application.php), wins;
 * - otherwise `config('pollora.comb')`, the configuration of a Pollora application;
 * - otherwise nothing: the package defaults.
 *
 * Over that, `COMB_<MODULE>` switches one module on or off, and `COMB_DISABLED` switches the whole package off.
 *
 * @internal
 */
final class SettingsLoader
{
    public const string CONFIG = 'COMB_CONFIG';

    public const string DISABLED = 'COMB_DISABLED';

    /**
     * @throws InvalidSettingsException when the configuration or a switch cannot be read
     */
    public static function load(int $siteId = 1): Settings
    {
        $switches = [];

        foreach (ModuleKey::cases() as $key) {
            $value = Switches::read($key->switchName());

            if ($value !== null) {
                $switches[$key->value] = $value;
            }
        }

        return SettingsResolver::resolve(self::configuration(), $siteId, $switches, Switches::read(self::DISABLED) === true);
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidSettingsException when COMB_CONFIG is not an array
     */
    private static function configuration(): array
    {
        if (defined(self::CONFIG)) {
            $config = constant(self::CONFIG);

            return is_array($config) ? $config : throw InvalidSettingsException::invalid(self::CONFIG, 'an array');
        }

        return self::application();
    }

    /**
     * What a Pollora (Laravel) application configured, when there is one; nothing otherwise.
     *
     * @return array<mixed>
     */
    private static function application(): array
    {
        if (! function_exists('config')) {
            return [];
        }

        try {
            $config = config('pollora.comb');
        } catch (Throwable) {
            return [];
        }

        return is_array($config) ? $config : [];
    }
}
