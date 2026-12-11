<?php

declare(strict_types=1);

namespace Pollora\Comb\Application;

use Pollora\Comb\Application\Port\RewriteRules;
use Pollora\Comb\Domain\Rewrite\RewriteFingerprint;

/**
 * Flushes the rewrite rules once when a module that changes them is turned on or off, and never otherwise.
 *
 * Without it, a rule that a module removes stays in the database until something else flushes: `/random/` would keep
 * answering, with a copy of the home page.
 */
final readonly class RewriteSync
{
    public function __construct(private RewriteRules $rules) {}

    /**
     * @return bool whether the rules were flushed
     */
    public function sync(BootReport $report): bool
    {
        $fingerprint = RewriteFingerprint::of($report->active());

        if (! $fingerprint->differsFrom($this->rules->storedFingerprint())) {
            return false;
        }

        $this->rules->flush();
        $this->rules->storeFingerprint($fingerprint->value);

        return true;
    }
}
