<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Infrastructure\Pollora\CombServiceProvider;
use Pollora\Comb\Infrastructure\Pollora\DoctorCombCheck;
use Pollora\Comb\Tests\Support\FakeApplication;
use Pollora\Comb\Tests\Support\FakeConfig;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Doctor\Domain\Enums\CheckStatus;
use Pollora\Doctor\Domain\Enums\RunContext;

it('merges the package configuration under pollora.comb, under what the application set', function (): void {
    $app = new FakeApplication(new FakeConfig(['pollora.comb' => ['feeds' => true]]));

    (new CombServiceProvider($app))->register();
    $config = $app->config->get('pollora.comb');

    expect($config)->toBeArray()
        ->and($config['feeds'])->toBeTrue()
        ->and($config['random_content'])->toBeTrue()
        ->and($config['enabled'])->toBeTrue();
});

it('adds its line to pollora:doctor, built on the boot report', function (): void {
    $app = new FakeApplication;
    (new CombServiceProvider($app))->register();
    Comb::boot(null, new RecordingHooks, []);

    $check = $app->make(DoctorCombCheck::class);

    expect($app->tags['pollora.doctor.checks'])->toBe([DoctorCombCheck::class])
        ->and($check)->toBeInstanceOf(DoctorCombCheck::class)
        ->and($check?->run(RunContext::Console)->status)->toBe(CheckStatus::Ok);
});

it('publishes the configuration file with the comb-config tag', function (): void {
    $provider = new CombServiceProvider(new FakeApplication);
    $provider->boot();

    $published = ServiceProvider::pathsToPublish(CombServiceProvider::class, 'comb-config');

    expect(array_values($published))->toBe(['/app/config/pollora/comb.php'])
        ->and(array_key_first($published))->toEndWith('/config/comb.php');
});

it('describes the state of the package to the doctor', function (?BootReport $report, CheckStatus $status, string $summary): void {
    $check = new DoctorCombCheck(static fn (): ?BootReport => $report);
    $result = $check->run(RunContext::Http);

    expect($check->id())->toBe('comb')
        ->and($check->label())->toBe('WordPress cleanup (Comb)')
        ->and($check->runsIn())->toBe([RunContext::Console, RunContext::Http])
        ->and($result->status)->toBe($status)
        ->and($result->summary)->toBe($summary);
})->with([
    'not booted' => [null, CheckStatus::Skipped, 'Comb has not booted: WordPress is not loaded in this process.'],
    'unreadable' => [BootReport::failed('Unknown setting "x".'), CheckStatus::Error, 'Comb cannot read its configuration, so it turns nothing off.'],
    'nothing on' => [BootReport::of([]), CheckStatus::Ok, 'Comb turns nothing off.'],
    'modules on' => [BootReport::of([ModuleKey::Emoji->value => ModuleState::Active, ModuleKey::Feeds->value => ModuleState::Active]), CheckStatus::Ok, 'Comb turns off: emoji, feeds.'],
]);
