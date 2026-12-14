<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Rewrite\RewriteFingerprint;

it('changes with the modules that change the rewrite rules', function (): void {
    $none = RewriteFingerprint::of([]);
    $random = RewriteFingerprint::of([ModuleKey::RandomContent]);
    $pings = RewriteFingerprint::of([ModuleKey::Pings]);

    expect($none->value)->not()->toBe($random->value)
        ->and($random->value)->not()->toBe($pings->value)
        ->and($none->value)->toHaveLength(16);
});

it('ignores the modules that do not change them', function (): void {
    expect(RewriteFingerprint::of([ModuleKey::RandomContent, ModuleKey::Emoji, ModuleKey::Feeds])->value)
        ->toBe(RewriteFingerprint::of([ModuleKey::RandomContent])->value);
});

it('tells a stored digest that describes another state, or none', function (): void {
    $fingerprint = RewriteFingerprint::of([ModuleKey::RandomContent]);

    expect($fingerprint->differsFrom($fingerprint->value))->toBeFalse()
        ->and($fingerprint->differsFrom(RewriteFingerprint::of([])->value))->toBeTrue()
        ->and($fingerprint->differsFrom(null))->toBeTrue()
        ->and($fingerprint->differsFrom(false))->toBeTrue();
});
