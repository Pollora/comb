<?php

declare(strict_types=1);

namespace Pollora\Comb\Application;

use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * One thing the package turns off.
 *
 * A module only adds and removes hooks when it is registered: no output buffer, no database query.
 */
interface Module
{
    public function key(): ModuleKey;

    /**
     * Whether this WordPress has the feature the module turns off. Read from what WordPress defines (a function, a
     * filter), never from its version number. A module that is not supported is left alone: it is not an error.
     */
    public function isSupported(): bool;

    /**
     * Adds and removes the hooks that turn the feature off.
     */
    public function register(HookRegistrar $hooks, ModuleSettings $settings): void;
}
