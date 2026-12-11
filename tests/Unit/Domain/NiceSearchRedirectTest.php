<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Search\NiceSearchRedirect;

it('moves a plain search only', function (string $path, array $query, string $base, bool $moves): void {
    expect(NiceSearchRedirect::applies($path, $query, $base))->toBe($moves);
})->with([
    'plain search' => ['/', ['s' => 'bees'], 'search', true],
    'under a sub-folder' => ['/blog/', ['s' => 'bees'], 'search', true],
    'already pretty' => ['/search/bees/', ['s' => 'bees'], 'search', false],
    'already pretty, no slash' => ['/search/bees', [], 'search', false],
    'already pretty, base only' => ['/search', ['s' => 'bees'], '/search/', false],
    'narrowed by another parameter' => ['/', ['s' => 'bees', 'post_type' => 'product'], 'search', false],
    'empty terms' => ['/', ['s' => '  '], 'search', false],
    'terms not a string' => ['/', ['s' => ['bees']], 'search', false],
    'no terms' => ['/', [], 'search', false],
    'no search base' => ['/', ['s' => 'bees'], '', false],
    'a page named like the base' => ['/searching/', ['s' => 'bees'], 'search', true],
    'translated base' => ['/recherche/abeilles/', ['s' => 'abeilles'], 'recherche', false],
]);
