<?php

declare(strict_types=1);

use Pollora\Comb\Comb;
use Pollora\Comb\Tests\Support\Wp;

/*
 * The unit suite: the doubles of WordPress are declared by tests/bootstrap.php, and every test starts from a clean
 * state and a package that has not booted.
 */

uses()->beforeEach(function (): void {
    Wp::reset();
    Comb::reset();
})->in('Unit');
