<?php

declare(strict_types=1);

namespace Pollora\Comb\Tests\Support;

/**
 * A configuration repository, as Laravel's `config` service answers it.
 */
final class FakeConfig
{
    /**
     * @param  array<string, mixed>  $items
     */
    public function __construct(public array $items = []) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->items[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->items[$key] = $value;
    }
}
