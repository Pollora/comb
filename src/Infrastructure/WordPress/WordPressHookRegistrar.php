<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Application\Port\HookRegistrar;

/**
 * Hooks through the WordPress plugin API: the registrar of a classic WordPress or a Bedrock site.
 */
final class WordPressHookRegistrar implements HookRegistrar
{
    public function addAction(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        add_action($hook, $callback, $priority, $acceptedArgs);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        add_filter($hook, $callback, $priority, $acceptedArgs);
    }

    public function removeAction(string $hook, callable|string $callback, int $priority = 10): void
    {
        remove_action($hook, $callback, $priority);
    }

    public function removeFilter(string $hook, callable|string $callback, int $priority = 10): void
    {
        remove_filter($hook, $callback, $priority);
    }
}
