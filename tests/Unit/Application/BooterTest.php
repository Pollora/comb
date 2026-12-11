<?php

declare(strict_types=1);

use Pollora\Comb\Application\Booter;
use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Domain\Settings\ModuleSettings;
use Pollora\Comb\Domain\Settings\Settings;
use Pollora\Comb\Tests\Support\RecordingHooks;

function fakeModule(ModuleKey $key, bool $supported = true): Module
{
    return new class($key, $supported) implements Module
    {
        public ?ModuleSettings $registeredWith = null;

        public function __construct(private ModuleKey $moduleKey, private bool $supported) {}

        public function key(): ModuleKey
        {
            return $this->moduleKey;
        }

        public function isSupported(): bool
        {
            return $this->supported;
        }

        public function register(HookRegistrar $hooks, ModuleSettings $settings): void
        {
            $this->registeredWith = $settings;
            $hooks->addFilter($this->moduleKey->value, '__return_false');
        }
    };
}

it('registers the modules that are on and supported, and reports on every module', function (): void {
    $random = fakeModule(ModuleKey::RandomContent, supported: false);
    $emoji = fakeModule(ModuleKey::Emoji);
    $feeds = fakeModule(ModuleKey::Feeds);
    $hooks = new RecordingHooks;

    $report = (new Booter([$random, $emoji, $feeds]))->boot(Settings::defaults(), $hooks);

    expect($report->state(ModuleKey::RandomContent))->toBe(ModuleState::Unsupported)
        ->and($report->state(ModuleKey::Emoji))->toBe(ModuleState::Active)
        ->and($report->state(ModuleKey::Feeds))->toBe(ModuleState::Off)
        ->and($report->state(ModuleKey::HeadLinks))->toBe(ModuleState::Unavailable)
        ->and($report->active())->toBe([ModuleKey::Emoji])
        ->and($report->isActive(ModuleKey::Emoji))->toBeTrue()
        ->and($report->error)->toBeNull()
        ->and(array_column($hooks->calls, 1))->toBe(['emoji'])
        ->and($emoji->registeredWith?->options)->toBe(['front' => true, 'admin' => false])
        ->and($random->registeredWith)->toBeNull();
});

it('registers nothing when the package is off', function (): void {
    $emoji = fakeModule(ModuleKey::Emoji);
    $hooks = new RecordingHooks;

    $report = (new Booter([$emoji]))->boot(Settings::of(false), $hooks);

    expect($report->state(ModuleKey::Emoji))->toBe(ModuleState::PackageOff)
        ->and($hooks->calls)->toBe([]);
});

it('reports a configuration that could not be read', function (): void {
    $report = BootReport::failed('Unknown setting "x".');

    expect($report->error)->toBe('Unknown setting "x".')
        ->and($report->active())->toBe([])
        ->and($report->state(ModuleKey::Feeds))->toBe(ModuleState::PackageOff);
});
