<?php

declare(strict_types=1);

namespace Pollora\Comb\Domain\Dashboard;

/**
 * A quantity measured against its limit (memory against the limit of PHP, disk space against the size of the disk),
 * with the tone a gauge takes: calm up to 70 %, a warning from 70 %, a danger from 90 %.
 */
final readonly class Meter
{
    public function __construct(
        public int $used,
        public int $total,
    ) {}

    /**
     * The share used, from 0 to 100 and rounded to one decimal; 0 when there is no total to measure against.
     */
    public function percent(): float
    {
        if ($this->total <= 0) {
            return 0.0;
        }

        return round(min(100.0, max(0.0, $this->used / $this->total * 100)), 1);
    }

    /**
     * `ok`, `warn` or `bad`.
     */
    public function tone(): string
    {
        $percent = $this->percent();

        return match (true) {
            $percent >= 90 => 'bad',
            $percent >= 70 => 'warn',
            default => 'ok',
        };
    }

    /**
     * A size in bytes as a short text: 512 B, 32 MB, 1.5 GB.
     */
    public static function bytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) max(0, $bytes);
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        $text = $unit === 0 || $value >= 100 ? (string) round($value) : rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $text.' '.$units[$unit];
    }
}
