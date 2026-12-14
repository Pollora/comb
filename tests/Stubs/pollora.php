<?php

declare(strict_types=1);

/*
 * The hook facades of pollora/framework that PolloraHookRegistrar calls, reduced to their signatures.
 *
 * The package does not depend on the framework (ARCH-06): PHPStan reads this file, and the unit tests load it, with a
 * recorder standing for the service behind each facade. The real facades are Pollora\Support\Facades\Action and
 * Filter of pollora/framework: keep the signatures the same.
 */

namespace Pollora\Support\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static object add(string|array<string> $hooks, callable|string|array<mixed> $callback, int $priority = 10, ?int $acceptedArgs = null)
 * @method static object|false remove(string $hook, callable|string|array<mixed>|null $callback = null, int $priority = 10)
 */
class Action extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'Pollora\\Hook\\Domain\\Contract\\Action';
    }
}

/**
 * @method static object add(string|array<string> $hooks, callable|string|array<mixed> $callback, int $priority = 10, ?int $acceptedArgs = null)
 * @method static object|false remove(string $hook, callable|string|array<mixed>|null $callback = null, int $priority = 10)
 */
class Filter extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'Pollora\\Hook\\Domain\\Contract\\Filter';
    }
}
