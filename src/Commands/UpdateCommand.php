<?php

declare(strict_types=1);

namespace App\Commands;

use App\Update\ComposerUpdateRunner;
use App\Update\UpdateRunner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class UpdateCommand extends Command
{
    private const PACKAGE = 'julienjovy/devx';

    public function __construct(private readonly ?UpdateRunner $runner = null)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('update')
            ->setDescription('Update the global Composer install of devx. Does not change the current project.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $runner = $this->runner ?? new ComposerUpdateRunner();
        $composer = $runner->composerBinary();

        if ($composer === null) {
            $output->writeln('Composer was not found on PATH.');
            $output->writeln('Install Composer, then run: composer global update '.self::PACKAGE);

            return 1;
        }

        if ($this->runningFromGlobalInstall()) {
            $output->writeln('Updating the global install of '.self::PACKAGE.'.');
        } else {
            $output->writeln('Updating the global install of '.self::PACKAGE.'. This checkout is left unchanged.');
        }

        return $runner->run([
            $composer,
            'global',
            'update',
            self::PACKAGE,
            '--with-dependencies',
            '--no-interaction',
        ], $output);
    }

    private function runningFromGlobalInstall(): bool
    {
        $home = getenv('COMPOSER_HOME');

        if (! is_string($home) || $home === '') {
            if (PHP_OS_FAMILY === 'Windows') {
                $appData = getenv('APPDATA');
                $home = is_string($appData) && $appData !== ''
                    ? $appData.DIRECTORY_SEPARATOR.'Composer'
                    : null;
            } else {
                $userHome = getenv('HOME');
                $home = is_string($userHome) && $userHome !== ''
                    ? $userHome.DIRECTORY_SEPARATOR.'.config'.DIRECTORY_SEPARATOR.'composer'
                    : null;
            }
        }

        if (! is_string($home) || $home === '') {
            return false;
        }

        $homeReal = realpath($home);
        $packageReal = realpath(dirname(__DIR__, 2));

        if ($homeReal === false || $packageReal === false) {
            return false;
        }

        $prefix = $homeReal.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR;

        if (PHP_OS_FAMILY === 'Windows') {
            return str_starts_with(strtolower($packageReal), strtolower($prefix));
        }

        return str_starts_with($packageReal, $prefix);
    }
}
