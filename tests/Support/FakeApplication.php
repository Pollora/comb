<?php

declare(strict_types=1);

namespace Pollora\Comb\Tests\Support;

use Closure;

/**
 * The part of a Laravel application a service provider calls, for the unit tests of the Pollora provider.
 */
final class FakeApplication
{
    /** @var array<string, Closure> */
    public array $singletons = [];

    /** @var array<string, list<string>> */
    public array $tags = [];

    public function __construct(public FakeConfig $config = new FakeConfig) {}

    public function make(string $abstract): mixed
    {
        return $abstract === 'config' ? $this->config : ($this->singletons[$abstract] ?? null)?->__invoke();
    }

    public function singleton(string $abstract, Closure $concrete): void
    {
        $this->singletons[$abstract] = $concrete;
    }

    /**
     * @param  list<string>  $abstracts
     */
    public function tag(array $abstracts, string $tag): void
    {
        $this->tags[$tag] = [...($this->tags[$tag] ?? []), ...$abstracts];
    }

    public function configPath(string $path = ''): string
    {
        return '/app/config'.($path === '' ? '' : '/'.$path);
    }
}
