<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Search;

/**
 * Decides whether a search request should move to its pretty URL (`/search/<terms>/`).
 *
 * Only a plain search moves: one whose query string holds nothing but a non-empty `s`. A search narrowed by other
 * parameters (a post type, a category, a page) keeps its URL, since the pretty one would lose them.
 */
final class NiceSearchRedirect
{
    /**
     * @param  string  $path  the path of the request, without its query string
     * @param  array<mixed>  $query  the parameters of the query string
     * @param  string  $searchBase  the search base of the rewrite rules (`search`, or its translation)
     */
    public static function applies(string $path, array $query, string $searchBase): bool
    {
        $searchBase = trim($searchBase, '/');

        if ($searchBase === '' || array_keys($query) !== ['s']) {
            return false;
        }

        $terms = $query['s'];

        if (! is_string($terms) || trim($terms) === '') {
            return false;
        }

        return ! str_contains(rtrim($path, '/').'/', '/'.$searchBase.'/');
    }
}
