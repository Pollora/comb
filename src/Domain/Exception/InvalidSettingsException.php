<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Exception;

use InvalidArgumentException;

/**
 * The configuration cannot be read as it is. The package then changes nothing, and says why.
 */
final class InvalidSettingsException extends InvalidArgumentException
{
    /**
     * A key that the package does not know: most likely a typo, which would otherwise do nothing in silence.
     */
    public static function unknownKey(string $path): self
    {
        return new self(sprintf('Unknown setting "%s".', $path));
    }

    /**
     * A value of the wrong type.
     */
    public static function invalid(string $path, string $expected): self
    {
        return new self(sprintf('The setting "%s" must be %s.', $path, $expected));
    }

    /**
     * A switch (constant or environment variable) that is neither true nor false.
     */
    public static function unreadableSwitch(string $name, string $value): self
    {
        return new self(sprintf('%s must be true or false, "%s" given.', $name, $value));
    }
}
