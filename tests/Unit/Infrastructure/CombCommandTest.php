<?php

declare(strict_types=1);

use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;
use Pollora\Comb\Infrastructure\WpCli\CombCommand;
use Pollora\Comb\Tests\Support\RecordingHooks;
use Pollora\Comb\Tests\Support\Wp;

it('lists every module with its default and its state', function (): void {
    Comb::boot(null, new RecordingHooks);

    (new CombCommand)->status();

    expect(WP_CLI::$out)->toContain('head_links | on | active', 'feeds | off | off')
        ->and(WP_CLI::$out)->toHaveCount(count(ModuleKey::cases()));
});

it('says when the package did not boot', function (): void {
    (new CombCommand)->status();

    expect(WP_CLI::$out)->toBe(['error: Comb did not boot: check that the package is installed with Composer and loaded before WordPress.']);
});

it('warns when the configuration cannot be read', function (): void {
    Wp::$config = ['nope' => true];
    Comb::boot(null, new RecordingHooks);

    (new CombCommand)->status();

    expect(WP_CLI::$out[0])->toBe('warning: The configuration cannot be read, so nothing is turned off: Unknown setting "nope".')
        ->and(WP_CLI::$out)->toContain('emoji | on | package off');
});

it('warns when the stored rules still serve random content', function (): void {
    $active = BootReport::of([ModuleKey::RandomContent->value => ModuleState::Active]);
    $rules = new WordPressRewriteRules;

    expect(CombCommand::problems($active, $rules))->toBe([]);

    Wp::$options['rewrite_rules'] = ['aléatoire/?$' => 'index.php?random=1'];

    expect(CombCommand::problems($active, $rules))->toHaveCount(1)
        ->and(CombCommand::problems(BootReport::of([]), $rules))->toBe([]);
});

it('finds a random content rule whatever its base', function (array|string|null $rules, bool $found): void {
    Wp::$options['rewrite_rules'] = $rules;

    expect((new WordPressRewriteRules)->hasRandomContentRule())->toBe($found);
})->with([
    'translated base' => [['aléatoire/?$' => 'index.php?random=1'], true],
    'by taxonomy' => [['random/category/(.+?)/?$' => 'index.php?category_name=$matches[1]&random=1'], true],
    'by post type' => [['hasard/product/?$' => 'index.php?post_type=product&random=1'], true],
    'none' => [['(.+?)/?$' => 'index.php?pagename=$matches[1]', 'x' => 3], false],
    'a lookalike' => [['x' => 'index.php?random=10', 'y' => 'index.php?notrandom=1'], false],
    'no rules stored' => [null, false],
    'not an array' => ['broken', false],
]);

it('stores and reads the digest of the rules, and flushes them softly', function (): void {
    $rules = new WordPressRewriteRules;

    expect($rules->storedFingerprint())->toBeNull();

    $rules->storeFingerprint('abc');
    $rules->flush();

    expect($rules->storedFingerprint())->toBe('abc')
        ->and(Wp::$flushes)->toBe(1);
});
