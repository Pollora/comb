<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Application\Port\RewriteRules;

/**
 * The rewrite rules of the current site, and the digest kept in an option next to them.
 *
 * The option is autoloaded: it is read on every request, and a few bytes in the autoloaded options cost no query.
 */
final class WordPressRewriteRules implements RewriteRules
{
    public const string OPTION = 'comb_rewrite_fingerprint';

    public function storedFingerprint(): mixed
    {
        return get_option(self::OPTION, null);
    }

    public function storeFingerprint(string $fingerprint): void
    {
        update_option(self::OPTION, $fingerprint, true);
    }

    public function flush(): void
    {
        flush_rewrite_rules(false);
    }

    /**
     * Whether the stored rules still send a URL to the random content redirect, whatever its base: the base follows
     * the language of the site (`aléatoire` in French) and the `wp_random_base` option, so the target is looked for,
     * not the pattern.
     */
    public function hasRandomContentRule(): bool
    {
        $rules = get_option('rewrite_rules');

        if (! is_array($rules)) {
            return false;
        }

        foreach ($rules as $target) {
            if (is_string($target) && preg_match('/[?&]random=1(?:&|$)/D', $target) === 1) {
                return true;
            }
        }

        return false;
    }
}
