<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Facade;
use Pollora\Comb\Infrastructure\Pollora\PolloraHookRegistrar;
use Pollora\Comb\Infrastructure\WordPress\WordPressHookRegistrar;
use Pollora\Comb\Tests\Support\Wp;

afterEach(function (): void {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication(null);
});

it('hands the hooks to the WordPress plugin API', function (): void {
    $hooks = new WordPressHookRegistrar;
    $callback = static fn (): bool => true;

    $hooks->addAction('init', $callback, 5, 0);
    $hooks->addFilter('the_title', $callback, 20, 2);
    $hooks->removeAction('wp_head', 'wp_shortlink_wp_head');
    $hooks->removeFilter('embed_oembed_html', 'wp_maybe_enqueue_oembed_host_js', 9);

    expect(Wp::$calls)->toBe([
        ['add_action', 'init', $callback, 5, 0],
        ['add_filter', 'the_title', $callback, 20, 2],
        ['remove_action', 'wp_head', 'wp_shortlink_wp_head', 10],
        ['remove_filter', 'embed_oembed_html', 'wp_maybe_enqueue_oembed_host_js', 9],
    ]);
});

it('is not available until the framework has an application', function (): void {
    expect(PolloraHookRegistrar::isAvailable())->toBeFalse();

    Facade::setFacadeApplication([]);

    expect(PolloraHookRegistrar::isAvailable())->toBeTrue();
});

it('hands the hooks to the framework once it is available', function (): void {
    $recorder = static fn (string $kind): object => new class($kind)
    {
        /** @var list<array<mixed>> */
        public array $calls = [];

        public function __construct(public string $kind) {}

        public function add(string $hook, callable|string $callback, int $priority, ?int $acceptedArgs): object
        {
            $this->calls[] = ['add', $hook, $callback, $priority, $acceptedArgs];

            return $this;
        }

        public function remove(string $hook, callable|string $callback, int $priority): object
        {
            $this->calls[] = ['remove', $hook, $callback, $priority];

            return $this;
        }
    };
    $action = $recorder('action');
    $filter = $recorder('filter');
    Facade::setFacadeApplication([
        'Pollora\\Hook\\Domain\\Contract\\Action' => $action,
        'Pollora\\Hook\\Domain\\Contract\\Filter' => $filter,
    ]);
    $hooks = new PolloraHookRegistrar;
    $callback = static fn (): bool => true;

    $hooks->addAction('init', $callback, 5, 0);
    $hooks->removeAction('wp_head', 'feed_links', 2);
    $hooks->addFilter('the_title', $callback, 20, 2);
    $hooks->removeFilter('the_title', 'wptexturize', 11);

    expect($action->calls)->toBe([['add', 'init', $callback, 5, 0], ['remove', 'wp_head', 'feed_links', 2]])
        ->and($filter->calls)->toBe([['add', 'the_title', $callback, 20, 2], ['remove', 'the_title', 'wptexturize', 11]])
        ->and(Wp::$calls)->toBe([]);
});
