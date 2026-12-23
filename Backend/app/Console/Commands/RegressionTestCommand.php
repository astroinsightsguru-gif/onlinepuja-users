<?php

namespace App\Console\Commands;

use App\Brain\RunLog;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Runs the regression suite (unit + feature) and records the outcome in
 * RunLog so failures surface in the same weekly doctor/review loop as
 * every other subsystem. Scheduled weekly; also runnable on demand:
 *   php artisan tests:run [--filter=Name]
 */
class RegressionTestCommand extends Command
{
    protected $signature = 'tests:run {--filter= : Optional PHPUnit filter}';

    protected $description = 'Run regression test suite (unit + feature) and log the result';

    public function handle(): int
    {
        $args = [PHP_BINARY, base_path('vendor/bin/phpunit'), '--testdox'];

        if ($filter = $this->option('filter')) {
            $args[] = '--filter=' . $filter;
        }

        $process = new Process($args, base_path());
        $process->setTimeout(600);
        $process->run();

        $output = $process->getOutput() . $process->getErrorOutput();
        $ok = $process->isSuccessful();

        $count = 0;
        if (preg_match('/Tests:\s*(\d+)/', $output, $m) || preg_match('/OK \((\d+) tests?/', $output, $m)) {
            $count = (int) $m[1];
        }

        $summary = $ok
            ? "Regression suite green ({$count} tests)"
            : 'Regression suite FAILED — see tail in detail';

        RunLog::record(
            'tests:run',
            'tests',
            $ok ? 'ok' : 'fail',
            $summary,
            ['tail' => substr($output, -2000)],
            $ok ? $count : 0,
            $ok ? 0 : 1
        );

        foreach (array_slice(explode("\n", trim($output)), -15) as $line) {
            $this->line($line);
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
