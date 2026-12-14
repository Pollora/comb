<?php

declare(strict_types=1);

/*
 * Bootstrap of the unit suite: Composer's autoloader, then the doubles of WordPress the adapters call.
 *
 * The doubles are declared here, never in tests/Pest.php: Pest loads Pest.php in every run, the integration suite
 * included, and a double declared there would collide with the real WordPress that suite loads.
 */

require_once dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/Stubs/doctor.php';
require_once __DIR__.'/Stubs/pollora.php';
require_once __DIR__.'/Support/wordpress.php';
require_once __DIR__.'/Support/subprocess.php';
