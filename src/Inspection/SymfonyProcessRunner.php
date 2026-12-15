<?php

declare(strict_types=1);

namespace App\Inspection;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class SymfonyProcessRunner implements ProcessRunner
{
    public function run(array $command, float $timeout = 3.0): RunResult
    {
        $argv = $command;

        if ($argv !== [] && ! str_contains($argv[0], '/') && ! str_contains($argv[0], '\\')) {
            $argv[0] = $this->resolveBinary($argv[0]);
        }

        $process = new Process($argv);
        $process->setTimeout($timeout);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return new RunResult($command, true, true, 124, '');
        } catch (\Throwable) {
            return RunResult::missing($command);
        }

        $output = trim($process->getOutput()."\n".$process->getErrorOutput());

        if (strlen($output) > 500) {
            $output = substr($output, 0, 500);
        }

        return new RunResult($command, true, false, $process->getExitCode() ?? 1, $output);
    }

    private function resolveBinary(string $name): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return $name;
        }

        $path = getenv('PATH');

        if ($path === false || $path === '') {
            return $name;
        }

        foreach (explode(PATH_SEPARATOR, $path) as $directory) {
            foreach (['.exe', '.bat', '.cmd', '.phar'] as $extension) {
                $candidate = $directory.DIRECTORY_SEPARATOR.$name.$extension;

                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return $name;
    }
}
