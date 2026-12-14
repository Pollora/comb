<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Rewrite;

use Pollora\Comb\Domain\Module\ModuleKey;

/**
 * A short digest of the state of the modules that change the rewrite rules.
 *
 * WordPress keeps its rewrite rules in the database: a module that removes a rule (the `/random/` one, say) only
 * takes effect once they are generated again. Storing this digest and comparing it on each request lets the package
 * flush the rules once, when that state changes, and never otherwise.
 */
final readonly class RewriteFingerprint
{
    private function __construct(public string $value) {}

    /**
     * The digest of the given modules: for each, whether it runs. A module that WordPress does not support counts as
     * not running, so that the first request after a WordPress update that brings the feature flushes as well.
     *
     * @param  list<ModuleKey>  $running  the modules that run
     */
    public static function of(array $running): self
    {
        $state = [];

        foreach (ModuleKey::cases() as $key) {
            if ($key->changesRewriteRules()) {
                $state[] = $key->value.'='.(in_array($key, $running, true) ? '1' : '0');
            }
        }

        return new self(substr(hash('sha256', implode(';', $state)), 0, 16));
    }

    /**
     * Whether a stored digest describes another state, or there is none yet.
     */
    public function differsFrom(mixed $stored): bool
    {
        return $stored !== $this->value;
    }
}
