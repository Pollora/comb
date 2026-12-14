<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Ping;

/**
 * Tells the links that point to the site itself from the others.
 *
 * A post that links to another post of the same site sends it a pingback, which WordPress 7.1 and later approve on
 * their own: the site ends up commenting on itself. Removing those links from the list a post pings stops that.
 */
final readonly class InternalLinks
{
    private string $home;

    /**
     * @param  string  $home  the address of the site, as `home_url()` gives it
     */
    public function __construct(string $home)
    {
        $this->home = self::withoutScheme($home);
    }

    /**
     * The links that point elsewhere, in their order.
     *
     * @param  array<mixed>  $links
     * @return list<mixed>
     */
    public function external(array $links): array
    {
        return array_values(array_filter($links, fn (mixed $link): bool => ! is_string($link) || ! $this->isInternal($link)));
    }

    /**
     * Whether the link points to the site: same host, and a path under the site's own. `https://example.com.evil.test`
     * is not under `https://example.com`.
     */
    public function isInternal(string $link): bool
    {
        if ($this->home === '') {
            return false;
        }

        $link = self::withoutScheme($link);

        if (! str_starts_with($link, $this->home)) {
            return false;
        }

        $next = substr($link, strlen($this->home), 1);

        return $next === '' || str_ends_with($this->home, '/') || in_array($next, ['/', '?', '#'], true);
    }

    /**
     * The address from its `//`, lower-cased up to the end of the host, so that `http` and `https` links compare alike.
     */
    private static function withoutScheme(string $url): string
    {
        $url = trim($url);

        if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//([^/?\#]*)(.*)$#isD', $url, $parts) !== 1) {
            return '';
        }

        return '//'.strtolower($parts[1]).$parts[2];
    }
}
