<?php

declare(strict_types=1);

namespace Pollora\Comb\Application\Port;

/**
 * The rewrite rules WordPress keeps in the database, and the digest stored next to them.
 */
interface RewriteRules
{
    /**
     * The digest stored by the last flush, whatever its type; null when there is none.
     */
    public function storedFingerprint(): mixed;

    /**
     * Stores the digest of the state the rules were generated for.
     */
    public function storeFingerprint(string $fingerprint): void;

    /**
     * Generates the rules again, without touching any server file.
     */
    public function flush(): void;
}
