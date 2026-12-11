<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Module;

/**
 * Where a module stands once the package has booted.
 */
enum ModuleState: string
{
    /** Registered: the feature is turned off. */
    case Active = 'active';

    /** Left alone by the configuration. */
    case Off = 'off';

    /** Left alone because the whole package is switched off. */
    case PackageOff = 'package off';

    /** Left alone because this WordPress does not have the feature. */
    case Unsupported = 'not applicable';

    /** Left alone because the package has no implementation of it in this version. */
    case Unavailable = 'unavailable';
}
