<?php

declare(strict_types=1);

namespace Pollora\Comb\Tests\Support;

use Pollora\Comb\Application\Port\HookRegistrar;

/**
 * A hook registrar that records what it is asked, for the unit tests of the modules.
 */
final class RecordingHooks implements HookRegistrar
{
    /** @var list<array{0: string, 1: string, 2: callable|string, 3: int, 4?: int}> */
    public array $calls = [];

    public function addAction(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        $this->calls[] = ['add_action', $hook, $callback, $priority, $acceptedArgs];
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void
    {
        $this->calls[] = ['add_filter', $hook, $callback, $priority, $acceptedArgs];
    }

    public function removeAction(string $hook, callable|string $callback, int $priority = 10): void
    {
        $this->calls[] = ['remove_action', $hook, $callback, $priority];
    }

    public function removeFilter(string $hook, callable|string $callback, int $priority = 10): void
    {
        $this->calls[] = ['remove_filter', $hook, $callback, $priority];
    }

    /**
     * The removals, as `hook callback priority` strings.
     *
     * @return list<string>
     */
    public function removals(): array
    {
        $removals = [];

        foreach ($this->calls as $call) {
            if (str_starts_with($call[0], 'remove_') && is_string($call[2])) {
                $removals[] = $call[1].' '.$call[2].' '.$call[3];
            }
        }

        return $removals;
    }

    /**
     * The callback added to a hook, null when there is none.
     */
    public function added(string $hook): mixed
    {
        foreach ($this->calls as $call) {
            if (str_starts_with($call[0], 'add_') && $call[1] === $hook) {
                return $call[2];
            }
        }

        return null;
    }

    /**
     * The priority a callback was added to a hook with, null when there is none.
     */
    public function priority(string $hook): ?int
    {
        foreach ($this->calls as $call) {
            if (str_starts_with($call[0], 'add_') && $call[1] === $hook) {
                return $call[3];
            }
        }

        return null;
    }
}
