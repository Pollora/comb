<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\WordPress;

use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Application\Port\HookRegistrar;
use Pollora\Comb\Comb;
use Pollora\Comb\Domain\Module\ModuleKey;

/**
 * Tools › Site Health: one test that says whether the configuration was applied, and a Comb section in the Info tab
 * with the state of every module.
 *
 * @internal
 */
final class SiteHealth
{
    public const string TEST = 'comb_configuration';

    public static function register(HookRegistrar $hooks): void
    {
        $hooks->addFilter('site_status_tests', self::addTest(...));
        $hooks->addFilter('debug_information', self::addSection(...));
    }

    /**
     * @return array<mixed>
     */
    public static function addTest(mixed $tests): array
    {
        $tests = is_array($tests) ? $tests : [];
        $direct = $tests['direct'] ?? [];
        $direct = is_array($direct) ? $direct : [];
        $direct[self::TEST] = ['label' => 'Comb', 'test' => static fn (): array => self::result(Comb::report())];
        $tests['direct'] = $direct;

        return $tests;
    }

    /**
     * The test result, in the shape Site Health expects.
     *
     * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
     */
    public static function result(?BootReport $report): array
    {
        $result = [
            'label' => 'Comb applies its configuration',
            'status' => 'good',
            'badge' => ['label' => 'Performance', 'color' => 'blue'],
            'description' => '<p>'.esc_html(sprintf('Active modules: %s.', self::activeList($report))).'</p>',
            'actions' => '',
            'test' => self::TEST,
        ];

        if (! $report instanceof BootReport) {
            $result['label'] = 'Comb has not started';
            $result['status'] = 'recommended';
            $result['description'] = '<p>'.esc_html('The package did not boot on this request, so it turns nothing off.').'</p>';
        } elseif ($report->error !== null) {
            $result['label'] = 'Comb cannot read its configuration';
            $result['status'] = 'critical';
            $result['description'] = '<p>'.esc_html($report->error).'</p><p>'.esc_html('Nothing is turned off until the configuration is fixed.').'</p>';
        }

        return $result;
    }

    /**
     * @return array<mixed>
     */
    public static function addSection(mixed $info): array
    {
        $info = is_array($info) ? $info : [];
        $report = Comb::report();
        $fields = [];

        if ($report?->error !== null) {
            $fields['error'] = ['label' => 'Configuration', 'value' => $report->error];
        }

        foreach (ModuleKey::cases() as $key) {
            $fields[$key->value] = ['label' => $key->value, 'value' => $report instanceof BootReport ? $report->state($key)->value : 'not booted'];
        }

        $info['comb'] = ['label' => 'Comb', 'fields' => $fields];

        return $info;
    }

    private static function activeList(?BootReport $report): string
    {
        $active = $report instanceof BootReport ? $report->active() : [];

        return $active === [] ? 'none' : implode(', ', array_map(static fn (ModuleKey $key): string => $key->value, $active));
    }
}
