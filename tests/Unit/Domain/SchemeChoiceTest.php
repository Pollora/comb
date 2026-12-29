<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Scheme\SchemeChoice;

it('gives the scheme of the package to a user who has none, or who has the core default without picking it', function (string $stored, string $core): void {
    expect(SchemeChoice::resolve($stored, $core, 'pollora', false))->toBe('pollora');
})->with([
    'none stored' => ['', 'modern'],
    'the default of WordPress 7' => ['modern', 'modern'],
    'the default before WordPress 7' => ['fresh', 'fresh'],
]);

it('leaves a user who picked another scheme with it', function (string $stored): void {
    expect(SchemeChoice::resolve($stored, 'modern', 'pollora', false))->toBe($stored);
})->with(['fresh', 'light', 'midnight', 'pollora']);

it('keeps the core default for a user who picked it after the module was on', function (): void {
    expect(SchemeChoice::resolve('modern', 'modern', 'pollora', true))->toBe('modern');
});

it('does not take Classic for the default of WordPress 7: it is a choice there', function (): void {
    expect(SchemeChoice::resolve('fresh', 'modern', 'pollora', false))->toBe('fresh');
});
