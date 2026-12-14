<?php

declare(strict_types=1);

namespace Pollora\Comb\Infrastructure\Pollora;

use Closure;
use Pollora\Comb\Application\BootReport;
use Pollora\Comb\Domain\Module\ModuleKey;
use Pollora\Doctor\Domain\Contracts\CheckInterface;
use Pollora\Doctor\Domain\Enums\RunContext;
use Pollora\Doctor\Domain\Models\CheckResult;

/**
 * The state of Comb, as one line of `pollora:doctor`. It reads; it changes nothing.
 *
 * @internal
 */
final readonly class DoctorCombCheck implements CheckInterface
{
    /**
     * @param  Closure(): ?BootReport  $report
     */
    public function __construct(private Closure $report) {}

    public function id(): string
    {
        return 'comb';
    }

    public function label(): string
    {
        return 'WordPress cleanup (Comb)';
    }

    public function runsIn(): array
    {
        return [RunContext::Console, RunContext::Http];
    }

    public function run(RunContext $context): CheckResult
    {
        $report = ($this->report)();

        if (! $report instanceof BootReport) {
            return CheckResult::skipped('Comb has not booted: WordPress is not loaded in this process.');
        }

        if ($report->error !== null) {
            return CheckResult::error('Comb cannot read its configuration, so it turns nothing off.', [$report->error], 'Fix config/pollora/comb.php, then run `wp comb status`.');
        }

        $active = array_map(static fn (ModuleKey $key): string => $key->value, $report->active());

        return CheckResult::ok($active === [] ? 'Comb turns nothing off.' : sprintf('Comb turns off: %s.', implode(', ', $active)));
    }
}
