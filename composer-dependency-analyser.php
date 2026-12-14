<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/*
 * ARCH-07: the harness preset (WordPress classes and functions, the tests), plus what is specific to this package.
 */
$configuration = require __DIR__.'/vendor/pollora/harness/presets/composer-dependency-analyser.php';

return $configuration
    // Pollora's doctor is read from the framework when it is installed: its contract is checked by name, and the
    // provider only registers the check when the interface exists.
    ->ignoreUnknownClassesRegex('~^Pollora\\\\Doctor\\\\~')
    // Pollora and Laravel are optional: PolloraHookRegistrar::isAvailable() checks class_exists() before using the
    // facades, and the service provider only runs inside a Laravel application.
    ->ignoreUnknownClasses(['Pollora\Support\Facades\Action', 'Pollora\Support\Facades\Filter'])
    ->ignoreErrorsOnPackage('illuminate/support', [ErrorType::DEV_DEPENDENCY_IN_PROD]);
