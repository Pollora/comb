<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Exception\InvalidSettingsException;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Infrastructure\Config\SettingsLoader;
use Pollora\Comb\Infrastructure\Config\Switches;
use Pollora\Comb\Tests\Support\Wp;

/*
 * Constants cannot be undefined: the tests that need one run in a separate PHP process (tests/Support/subprocess.php).
 */

function withEnvironment(array $variables, Closure $test): mixed
{
    foreach ($variables as $name => $value) {
        $_ENV[$name] = $value;
    }

    try {
        return $test();
    } finally {
        foreach (array_keys($variables) as $name) {
            unset($_ENV[$name]);
        }
    }
}

it('reads a switch as tolerant booleans', function (string $value, ?bool $expected): void {
    expect(withEnvironment(['COMB_TEST_SWITCH' => $value], static fn (): ?bool => Switches::read('COMB_TEST_SWITCH')))->toBe($expected);
})->with([
    ['true', true], ['1', true], ['on', true], ['YES', true], [' true ', true],
    ['false', false], ['0', false], ['off', false], ['no', false],
    ['', null], ['   ', null],
]);

it('reads a switch that is not set as none', function (): void {
    expect(Switches::read('COMB_NEVER_SET'))->toBeNull();
});

it('reads the server environment, then the process environment', function (): void {
    $_SERVER['COMB_TEST_SERVER'] = 'off';
    putenv('COMB_TEST_PROCESS=on');

    try {
        expect(Switches::read('COMB_TEST_SERVER'))->toBeFalse()
            ->and(Switches::read('COMB_TEST_PROCESS'))->toBeTrue();
    } finally {
        unset($_SERVER['COMB_TEST_SERVER']);
        putenv('COMB_TEST_PROCESS');
    }
});

it('refuses a switch that is neither true nor false', function (): void {
    withEnvironment(['COMB_TEST_SWITCH' => 'maybe'], static fn (): ?bool => Switches::read('COMB_TEST_SWITCH'));
})->throws(InvalidSettingsException::class, 'COMB_TEST_SWITCH must be true or false, "maybe" given.');

it('applies the package defaults without any configuration', function (): void {
    expect(SettingsLoader::load()->enabledModules())->toBe([ModuleKey::RandomContent, ModuleKey::HeadLinks, ModuleKey::Emoji, ModuleKey::SelfPings, ModuleKey::Scheme]);
});

it('reads the configuration of a Pollora application', function (): void {
    Wp::$config = ['feeds' => true, 'sites' => [3 => ['emoji' => false]]];

    $settings = SettingsLoader::load(3);

    expect($settings->module(ModuleKey::Feeds)->enabled)->toBeTrue()
        ->and($settings->module(ModuleKey::Emoji)->enabled)->toBeFalse();
});

it('falls back to the defaults when the application cannot answer', function (mixed $config, bool $throws): void {
    Wp::$config = $config;
    Wp::$configThrows = $throws;

    expect(SettingsLoader::load()->module(ModuleKey::RandomContent)->enabled)->toBeTrue();
})->with([
    'no configuration' => [null, false],
    'not an array' => ['comb', false],
    'no application' => [['random_content' => false], true],
]);

it('lets the module switches and the kill switch win', function (): void {
    Wp::$config = ['feeds' => false];

    $settings = withEnvironment(['COMB_FEEDS' => 'true', 'COMB_RANDOM_CONTENT' => 'off'], static fn () => SettingsLoader::load());

    expect($settings->module(ModuleKey::Feeds)->enabled)->toBeTrue()
        ->and($settings->module(ModuleKey::RandomContent)->enabled)->toBeFalse()
        ->and(withEnvironment(['COMB_DISABLED' => '1'], static fn () => SettingsLoader::load())->enabled)->toBeFalse();
});

it('prefers COMB_CONFIG to the application, and refuses one that is not an array', function (): void {
    $prefers = runPhp(<<<'PHP'
        define('COMB_CONFIG', ['feeds' => true]);
        Pollora\Comb\Tests\Support\Wp::$config = ['feeds' => false];
        echo json_encode(Pollora\Comb\Infrastructure\Config\SettingsLoader::load()->module(Pollora\Comb\Domain\Module\ModuleKey::Feeds)->enabled);
        PHP);
    $refuses = runPhp(<<<'PHP'
        define('COMB_CONFIG', 'feeds');
        try { Pollora\Comb\Infrastructure\Config\SettingsLoader::load(); } catch (Pollora\Comb\Domain\Exception\InvalidSettingsException $e) { echo $e->getMessage(); }
        PHP);

    expect($prefers)->toBe('true')
        ->and($refuses)->toBe('The setting "COMB_CONFIG" must be an array.');
});

it('reads a switch defined as a constant, null meaning unset', function (): void {
    $output = runPhp(<<<'PHP'
        define('COMB_A', true); define('COMB_B', null); define('COMB_C', 0); define('COMB_D', 1.5);
        $read = [];
        foreach (['COMB_A', 'COMB_B', 'COMB_C'] as $name) { $read[] = Pollora\Comb\Infrastructure\Config\Switches::read($name); }
        try { Pollora\Comb\Infrastructure\Config\Switches::read('COMB_D'); } catch (Pollora\Comb\Domain\Exception\InvalidSettingsException $e) { $read[] = $e->getMessage(); }
        echo json_encode($read);
        PHP);

    expect($output)->toBe('[true,null,false,"COMB_D must be true or false, \"1.5\" given."]');
});
