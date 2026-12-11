<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WpCli;

use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Comb\Domain\Module\ModuleState;
use Pollora\Comb\Infrastructure\WordPress\WordPressRewriteRules;
use WP_CLI;

/**
 * Shows what Comb turns off on this site.
 *
 * @internal
 */
final class CombCommand
{
    /**
     * Lists every module with its state, and checks that the stored rewrite rules agree with it.
     *
     * ## EXAMPLES
     *
     *     wp comb status
     *
     * @param  list<string>  $args
     * @param  array<string, string>  $assocArgs
     */
    public function status(array $args = [], array $assocArgs = []): void
    {
        $report = Comb::report();

        if (! $report instanceof BootReport) {
            WP_CLI::error('Comb did not boot: check that the package is installed with Composer and loaded before WordPress.');

            return;
        }

        if ($report->error !== null) {
            WP_CLI::warning('The configuration cannot be read, so nothing is turned off: '.$report->error);
        }

        WP_CLI\Utils\format_items('table', self::rows($report), ['module', 'default', 'state']);

        foreach (self::problems($report, new WordPressRewriteRules) as $problem) {
            WP_CLI::warning($problem);
        }
    }

    /**
     * @return list<array{module: string, default: string, state: string}>
     */
    public static function rows(BootReport $report): array
    {
        return array_map(static fn (ModuleKey $key): array => [
            'module' => $key->value,
            'default' => $key->enabledByDefault() ? 'on' : 'off',
            'state' => $report->state($key)->value,
        ], ModuleKey::cases());
    }

    /**
     * What looks wrong on the site, in words.
     *
     * @return list<string>
     */
    public static function problems(BootReport $report, WordPressRewriteRules $rules): array
    {
        if ($report->state(ModuleKey::RandomContent) === ModuleState::Active && $rules->hasRandomContentRule()) {
            return ['The stored rewrite rules still serve random content: they are flushed on the next web request, or now with `wp rewrite flush`.'];
        }

        return [];
    }
}
