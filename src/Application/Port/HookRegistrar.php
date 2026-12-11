<?php

declare(strict_types=1);

namespace Pollora\Comb\Application\Port;

/**
 * Adds and removes hooks.
 *
 * The modules never call `add_filter()` or `remove_action()` themselves: on a classic WordPress the calls go to the
 * plugin API, on Pollora to the framework's hook layer, and in the unit tests to a recorder.
 */
interface HookRegistrar
{
    /**
     * @param  callable  $callback  what runs on the action
     * @param  int  $priority  lower runs earlier
     * @param  int  $acceptedArgs  how many arguments the callback takes
     */
    public function addAction(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void;

    /**
     * @param  callable  $callback  what returns the filtered value
     * @param  int  $priority  lower runs earlier
     * @param  int  $acceptedArgs  how many arguments the callback takes
     */
    public function addFilter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void;

    /**
     * Takes a callback off an action. The callbacks removed here are core functions referenced by name in
     * `default-filters.php`, hence the string.
     *
     * @param  callable|string  $callback  the callback to remove
     * @param  int  $priority  the priority it was added with: a different one removes nothing
     */
    public function removeAction(string $hook, callable|string $callback, int $priority = 10): void;

    /**
     * Takes a callback off a filter.
     *
     * @param  callable|string  $callback  the callback to remove
     * @param  int  $priority  the priority it was added with: a different one removes nothing
     */
    public function removeFilter(string $hook, callable|string $callback, int $priority = 10): void;
}
