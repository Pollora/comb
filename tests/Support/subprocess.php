<?php

declare(strict_types=1);

/**
 * Runs PHP code in a separate process, after the unit bootstrap, and returns what it printed: for the tests that
 * define constants, which cannot be undefined afterwards.
 */
function runPhp(string $code): string
{
    $bootstrap = var_export(dirname(__DIR__).'/bootstrap.php', true);
    $script = tempnam(sys_get_temp_dir(), 'comb');
    file_put_contents($script, "<?php\nrequire {$bootstrap};\n{$code}\n");

    try {
        $output = shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($script).' 2>&1');
    } finally {
        unlink($script);
    }

    return is_string($output) ? $output : '';
}
