<?php

declare(strict_types=1);

use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Infrastructure\WordPress\SiteHealth;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Comb\Tests\Support\Wp;

it('adds its test and its section to Site Health', function (): void {
    $hooks = new RecordingHooks;
    SiteHealth::register($hooks);
    Comb::boot(null, new RecordingHooks, []);

    $addTest = $hooks->added('site_status_tests');
    $addSection = $hooks->added('debug_information');
    assert(is_callable($addTest) && is_callable($addSection));
    $tests = $addTest(['direct' => ['other' => []], 'async' => []]);
    $test = $tests['direct'][SiteHealth::TEST]['test'];
    assert(is_callable($test));
    $info = $addSection(['wp-core' => []]);

    expect($tests['direct'])->toHaveKeys(['other', SiteHealth::TEST])
        ->and($tests['async'])->toBe([])
        ->and($test()['status'])->toBe('good')
        ->and($info)->toHaveKeys(['wp-core', 'comb'])
        ->and($info['comb']['fields']['feeds'])->toBe(['label' => 'feeds', 'value' => 'unavailable'])
        ->and($info['comb']['fields'])->not()->toHaveKey('error');
});

it('starts from nothing when another plugin broke the arrays', function (): void {
    expect(SiteHealth::addTest('broken'))->toHaveKey('direct')
        ->and(SiteHealth::addTest(['direct' => 'broken'])['direct'])->toHaveKey(SiteHealth::TEST)
        ->and(SiteHealth::addSection(null))->toHaveKey('comb');
});

it('lists the active modules when the configuration is applied', function (): void {
    $result = SiteHealth::result(BootReport::of([ModuleKey::Emoji->value => ModuleState::Active, ModuleKey::HeadLinks->value => ModuleState::Active]));

    expect($result['status'])->toBe('good')
        ->and($result['description'])->toBe('<p>Active modules: head_links, emoji.</p>')
        ->and(SiteHealth::result(BootReport::of([]))['description'])->toBe('<p>Active modules: none.</p>');
});

it('is critical when the configuration cannot be read', function (): void {
    $result = SiteHealth::result(BootReport::failed('Unknown setting "random".'));

    expect($result['status'])->toBe('critical')
        ->and($result['label'])->toBe('Comb cannot read its configuration')
        ->and($result['description'])->toContain('Unknown setting &quot;random&quot;.');
});

it('recommends a look when the package did not boot', function (): void {
    expect(SiteHealth::result(null)['status'])->toBe('recommended')
        ->and(SiteHealth::addSection([])['comb']['fields']['emoji']['value'])->toBe('not booted');
});

it('shows the configuration error in its section', function (): void {
    Comb::boot(null, new RecordingHooks, []);
    Comb::reset();
    Wp::$config = ['nope' => true];
    Comb::boot(null, new RecordingHooks);

    expect(SiteHealth::addSection([])['comb']['fields']['error'])->toBe(['label' => 'Configuration', 'value' => 'Unknown setting "nope".']);
});
