<?php

declare(strict_types=1);

/**
 * Sets the permalink structure and generates the rules again, the way saving Settings › Permalinks does.
 */
function usePermalinks(string $structure): void
{
    $rewrite = $GLOBALS['wp_rewrite'];
    assert($rewrite instanceof WP_Rewrite);
    $rewrite->set_permalink_structure($structure);
    $rewrite->flush_rules(false);
}
