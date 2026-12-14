<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\Pollora;

use Illuminate\Support\ServiceProvider;
use Pollora\Comb\Comb;

/**
 * Laravel discovers this provider inside a Pollora project: it brings the configuration file and the line of
 * `pollora:doctor`. The modules themselves are registered on `muplugins_loaded` by the package's bootstrap, as on any
 * WordPress, which on Pollora is after this provider is registered and before the REST API is answered.
 *
 * Settings live under `pollora.comb`, in `config/pollora/comb.php` (published with the `comb-config` tag).
 *
 * @internal
 */
final class CombServiceProvider extends ServiceProvider
{
    private const string DOCTOR_CHECK = 'Pollora\\Doctor\\Domain\\Contracts\\CheckInterface';

    /** The tag the framework's doctor collects its checks from; not read from its class, which may be absent. */
    private const string DOCTOR_TAG = 'pollora.doctor.checks';

    public function register(): void
    {
        $this->mergeConfigFrom(self::configFile(), 'pollora.comb');

        if (interface_exists(self::DOCTOR_CHECK)) {
            $this->app->singleton(DoctorCombCheck::class, static fn (): DoctorCombCheck => new DoctorCombCheck(Comb::report(...)));
            $this->app->tag([DoctorCombCheck::class], self::DOCTOR_TAG);
        }
    }

    public function boot(): void
    {
        $this->publishes([self::configFile() => $this->app->configPath('pollora/comb.php')], 'comb-config');
    }

    private static function configFile(): string
    {
        return dirname(__DIR__, 3).'/config/comb.php';
    }
}
