<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\Pollora;

use Illuminate\Support\Facades\Facade;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Support\Facades\Action;
use Pollora\Support\Facades\Filter;

/**
 * Hooks through Pollora's `Action` and `Filter` layer, so that they take part in the framework's own lifecycle.
 *
 * The layer hands closures and `[object, method]` callbacks to WordPress as they are: a filter that receives an
 * argument by reference (`pre_ping`) keeps it.
 *
 * Only built once {@see self::isAvailable()} said yes, so that a classic WordPress never loads it.
 */
final class PolloraHookRegistrar implements HookRegistrar
{
    /**
     * Whether the framework's facades can be called in this process: they may be autoloadable while the application
     * behind them is not set yet, and calling them then throws.
     */
    public static function isAvailable(): bool
    {
        if (! class_exists(Action::class) || ! class_exists(Filter::class) || ! class_exists(Facade::class)) {
            return false;
        }

        return Facade::getFacadeApplication() !== null;
    }

    public function addAction(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        Action::add($hook, $callback, $priority, $acceptedArgs);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        Filter::add($hook, $callback, $priority, $acceptedArgs);
    }

    public function removeAction(string $hook, callable|string $callback, int $priority = 10): void
    {
        Action::remove($hook, $callback, $priority);
    }

    public function removeFilter(string $hook, callable|string $callback, int $priority = 10): void
    {
        Filter::remove($hook, $callback, $priority);
    }
}
