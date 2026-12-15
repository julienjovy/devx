<?php

declare(strict_types=1);

namespace App\Update;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class ComposerUpdateRunner implements UpdateRunner
{
    public function composerBinary(): ?string
    {
        $path = getenv('PATH');

        if ($path === false || $path === '') {
            return null;
        }

        $extensions = PHP_OS_FAMILY === 'Windows'
            ? ['.bat', '.cmd', '.phar', '.exe']
            : [''];

        foreach (explode(PATH_SEPARATOR, $path) as $directory) {
            if ($directory === '') {
                continue;
            }

            foreach ($extensions as $extension) {
                $candidate = $directory.DIRECTORY_SEPARATOR.'composer'.$extension;

                if (is_file($candidate) && (PHP_OS_FAMILY === 'Windows' || is_executable($candidate))) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    public function run(array $command, OutputInterface $output): int
    {
        $process = new Process($command);
        $process->setTimeout(300);

        try {
            $exitCode = $process->run(function (string $type, string $chunk) use ($output): void {
                $output->write($chunk);
            });
        } catch (ProcessTimedOutException) {
            $output->writeln('Composer timed out after 300 seconds.');

            return 1;
        } catch (\Throwable) {
            $output->writeln('Could not start Composer.');

            return 1;
        }

        return $exitCode;
    }
}
