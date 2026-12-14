<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress\Modules;

use Pollora\Comb\Application\Module;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Settings\ModuleSettings;

/**
 * Turns pingbacks, trackbacks and enclosures off.
 *
 * Options, all on when the module is: `outgoing` (pingbacks, trackbacks and ping services sent on publication),
 * `incoming` (pings received: closed on every post, and the `/trackback/` rules removed) and `enclosures` (the HEAD
 * request sent to every media link of a post on publication). Off by default.
 *
 * The XML-RPC methods are left alone: closing pings already makes `pingback.ping` refuse, and the methods are what
 * pollora/hornet reads to tell whether XML-RPC is open.
 */
final class PingsModule implements Module
{
    public function key(): ModuleKey
    {
        return ModuleKey::Pings;
    }

    public function isSupported(): bool
    {
        return true;
    }

    public function register(HookRegistrar $hooks, ModuleSettings $settings): void
    {
        if ($settings->flag('outgoing')) {
            $hooks->removeAction('do_all_pings', 'do_all_pingbacks');
            $hooks->removeAction('do_all_pings', 'do_all_trackbacks');
            $hooks->removeAction('do_all_pings', 'generic_ping');
        }

        if ($settings->flag('enclosures')) {
            $hooks->removeAction('do_all_pings', 'do_all_enclosures');
        }

        if ($settings->flag('incoming')) {
            $hooks->addFilter('pings_open', '__return_false', PHP_INT_MAX);
            $hooks->addFilter('rewrite_rules_array', self::withoutTrackbackRules(...));
        }
    }

    /**
     * The rewrite rules, without those that lead to a trackback (`…/trackback/`, whose query carries `tb=1`).
     */
    public static function withoutTrackbackRules(mixed $rules): mixed
    {
        if (! is_array($rules)) {
            return $rules;
        }

        return array_filter($rules, static fn (mixed $query): bool => ! is_string($query) || preg_match('/[?&]tb=1(?:&|$)/D', $query) !== 1);
    }
}
