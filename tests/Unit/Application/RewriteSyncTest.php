<?php

declare(strict_types=1);

use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Application\Port\RewriteRules;
use Pollora\Comb\Application\RewriteSync;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Domain\Rewrite\RewriteFingerprint;

function memoryRules(mixed $stored = null): RewriteRules
{
    return new class($stored) implements RewriteRules
    {
        public int $flushes = 0;

        public function __construct(public mixed $stored) {}

        public function storedFingerprint(): mixed
        {
            return $this->stored;
        }

        public function storeFingerprint(string $fingerprint): void
        {
            $this->stored = $fingerprint;
        }

        public function flush(): void
        {
            $this->flushes++;
        }
    };
}

it('flushes once when the state changes, then never again', function (): void {
    $rules = memoryRules();
    $sync = new RewriteSync($rules);
    $report = BootReport::of([ModuleKey::RandomContent->value => ModuleState::Active]);

    expect($sync->sync($report))->toBeTrue()
        ->and($sync->sync($report))->toBeFalse()
        ->and($rules->flushes)->toBe(1)
        ->and($rules->storedFingerprint())->toBe(RewriteFingerprint::of([ModuleKey::RandomContent])->value);
});

it('flushes again when a module that changes the rules is turned off', function (): void {
    $rules = memoryRules(RewriteFingerprint::of([ModuleKey::RandomContent])->value);

    expect((new RewriteSync($rules))->sync(BootReport::of([ModuleKey::RandomContent->value => ModuleState::Off])))->toBeTrue()
        ->and($rules->flushes)->toBe(1);
});

it('leaves the rules alone when only other modules change', function (): void {
    $rules = memoryRules(RewriteFingerprint::of([])->value);

    expect((new RewriteSync($rules))->sync(BootReport::of([ModuleKey::Emoji->value => ModuleState::Active])))->toBeFalse()
        ->and($rules->flushes)->toBe(0);
});
