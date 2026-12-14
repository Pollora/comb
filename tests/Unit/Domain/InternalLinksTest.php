<?php

declare(strict_types=1);

use Pollora\Comb\Domain\Ping\InternalLinks;

it('tells the links to the site from the others', function (string $link, bool $internal): void {
    expect((new InternalLinks('https://Example.test/blog'))->isInternal($link))->toBe($internal);
})->with([
    'the site itself' => ['https://example.test/blog', true],
    'a post' => ['https://example.test/blog/hello/', true],
    'over http' => ['http://example.test/blog/hello/', true],
    'protocol-relative' => ['//example.test/blog/hello/', true],
    'host in capitals' => ['https://EXAMPLE.test/blog/hello', true],
    'a query' => ['https://example.test/blog?p=1', true],
    'a fragment' => ['https://example.test/blog#top', true],
    'another path' => ['https://example.test/blogroll', false],
    'outside the site path' => ['https://example.test/shop/', false],
    'a longer host' => ['https://example.test.evil.test/blog/', false],
    'another site' => ['https://other.test/blog/', false],
    'not a URL' => ['/blog/hello/', false],
]);

it('matches every path of a site served from its root', function (): void {
    $links = new InternalLinks('https://example.test/');

    expect($links->isInternal('https://example.test/hello/'))->toBeTrue()
        ->and($links->isInternal('https://example.test.evil.test/'))->toBeFalse();
});

it('keeps the external links in their order', function (): void {
    $links = new InternalLinks('https://example.test');

    expect($links->external(['https://other.test/a', 'https://example.test/b', 42, 'https://third.test/c']))
        ->toBe(['https://other.test/a', 42, 'https://third.test/c']);
});

it('treats no link as internal when the site address is unusable', function (): void {
    expect((new InternalLinks(''))->isInternal('https://example.test/'))->toBeFalse();
});
