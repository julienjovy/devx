<?php

namespace App\Commands;

use App\Services\Doctor\CheckMode;
use App\Services\Doctor\FrameworkDetector;
use App\Services\Doctor\PackageAdvisor;
use App\Services\Doctor\ProjectScanner;
use App\Utils\Logo;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

/* **

*/

class DoctorCommand extends Command
{
    protected static $defaultName = 'doctor';

    private InputInterface $input;

    private OutputInterface $output;

    protected function configure(): void
    {
        $this
            ->setName('doctor')
            ->setDescription('Checks your local development environment for required tools and project structure.')
            ->addOption(
                'project',
                'p',
                InputOption::VALUE_NONE,
                'Only run project-level checks (like .env, vendor/, artisan, etc.)'
            )
            ->addOption(
                'system',
                's',
                InputOption::VALUE_NONE,
                'Only check system tools (PHP, Composer, Node, Docker, etc.)'
            )
            ->addOption(
                'all',
                'a',
                InputOption::VALUE_NONE,
                'Run both project and system checks'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->input = $input;
        $this->output = $output;
        $io = new SymfonyStyle($this->input, $this->output);

        Logo::render($io, 'DOCTOR');

        $composer = ProjectScanner::readJson('composer.json');
        $packageJson = ProjectScanner::readJson('package.json');

        $composerRequire = $this->manifestSection($composer['data'], 'require');
        $composerRequireDev = $this->manifestSection($composer['data'], 'require-dev');
        $npmDependencies = $this->manifestSection($packageJson['data'], 'dependencies');
        $npmDevDependencies = $this->manifestSection($packageJson['data'], 'devDependencies');

        $framework = FrameworkDetector::detect($composerRequire);
        $jsFramework = FrameworkDetector::detectJavascript($npmDependencies + $npmDevDependencies);
        $mode = CheckMode::fromInput($input);

        match ($mode) {
            CheckMode::SYSTEM => $this->runSystemChecks($io),
            CheckMode::PROJECT => $this->runProjectChecks($io, $framework, $jsFramework, $composerRequire, $composerRequireDev, $composer['invalid'], $packageJson['invalid']),
            CheckMode::ALL => (function () use ($io, $framework, $jsFramework, $composerRequire, $composerRequireDev, $composer, $packageJson) {
                $this->runSystemChecks($io);
                $this->runProjectChecks($io, $framework, $jsFramework, $composerRequire, $composerRequireDev, $composer['invalid'], $packageJson['invalid']);
            })()
        };

        return Command::SUCCESS;
    }

    private function runSystemChecks(SymfonyStyle $io): void
    {
        $io->section('🛠 System Tools');

        $ok = [];
        $warnings = [];
        $errors = [];

        $this->checkTool($ok, $warnings, $errors, 'PHP', 'php -v', true);
        $this->checkTool($ok, $warnings, $errors, 'Composer', 'composer -V', true);
        $this->checkTool($ok, $warnings, $errors, 'Node.js', 'node -v');
        $this->checkTool($ok, $warnings, $errors, 'npm', 'npm -v');
        $this->checkTool($ok, $warnings, $errors, 'nvm', 'nvm --version');
        $this->checkTool($ok, $warnings, $errors, 'Docker', 'docker -v');

        $this->flushChecks($io, $ok, $warnings, $errors);
    }

    private function runProjectChecks(
        SymfonyStyle $io,
        ?string $framework,
        ?string $jsFramework,
        array $require,
        array $requireDev,
        bool $composerInvalid,
        bool $packageJsonInvalid,
    ): void {
        $io->section('📁 Project structure');

        $ok = [];
        $warnings = [];

        if ($composerInvalid) {
            $warnings[] = '⚠ composer.json is not valid JSON';
        }
        if ($packageJsonInvalid) {
            $warnings[] = '⚠ package.json is not valid JSON';
        }

        $this->recordCheck($ok, $warnings, ProjectScanner::fileExists('.env'), '✅ .env file found', '⚠ .env missing');

        if ($framework === 'laravel') {
            $this->recordCheck($ok, $warnings, ProjectScanner::fileExists('artisan'), '✔ Laravel project detected', '⚠ artisan not found — not a Laravel project?');
        }

        if ($jsFramework) {
            $ok[] = '✔ '.ucfirst($jsFramework).' detected in package.json';
        }

        $this->recordCheck($ok, $warnings, ProjectScanner::dirExists('vendor'), '✔ vendor/ exists', '⚠ vendor/ missing — run composer install');

        if (ProjectScanner::fileExists('package.json')) {
            $this->recordCheck($ok, $warnings, ProjectScanner::dirExists('node_modules'), '✔ node_modules/ exists', '⚠ node_modules/ folder missing — run npm install');
        }

        $this->flushChecks($io, $ok, $warnings);

        if ($framework && $io->confirm("Do you want suggestions for useful $framework packages?", true)) {
            $suggestions = PackageAdvisor::getSuggestions($framework, $require, $requireDev);
            if (empty($suggestions)) {
                $io->success("No missing popular packages detected for $framework.");
            } else {
                foreach ($suggestions as $category => $packages) {
                    $rows = [];
                    foreach ($packages as $pkg => $desc) {
                        $rows[] = [$pkg, $desc];
                    }
                    $io->table([strtoupper($category).' Package', 'Description'], $rows);
                }
                $flat = [];
                foreach ($suggestions as $group => $items) {
                    foreach ($items as $pkg => $desc) {
                        $flat[$pkg] = "$pkg — $desc";
                    }
                }

                /** @var QuestionHelper $helper */
                $helper = $this->getHelper('question');

                $question = new ChoiceQuestion(
                    'Which packages would you like to install?',
                    array_values($flat)
                );
                $question->setMultiselect(true);

                $selected = $helper->ask($this->input, $this->output, $question);
                $toInstall = array_keys(array_filter($flat, fn ($desc) => in_array($desc, $selected)));

                if (! empty($toInstall)) {
                    $pkgList = implode(' ', $toInstall);
                    if ($io->confirm("Install now using Composer? [composer require $pkgList]", true)) {
                        $process = Process::fromShellCommandline("composer require $pkgList");
                        $process->run(function ($type, $buffer) use ($io) {
                            $io->write($buffer);
                        });

                        if ($process->isSuccessful()) {
                            $io->success('✅ Packages installed successfully.');
                        } else {
                            $io->error('❌ Composer installation failed.');
                        }
                    }
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    private function manifestSection(array $manifest, string $key): array
    {
        $section = $manifest[$key] ?? [];

        return is_array($section) ? $section : [];
    }

    /**
     * @param  list<string>  $ok
     * @param  list<string>  $warnings
     */
    private function recordCheck(array &$ok, array &$warnings, bool $passed, string $okMessage, string $warnMessage): void
    {
        if ($passed) {
            $ok[] = $okMessage;

            return;
        }

        $warnings[] = $warnMessage;
    }

    /**
     * @param  list<string>  $ok
     * @param  list<string>  $warnings
     * @param  list<string>  $errors
     */
    private function checkTool(array &$ok, array &$warnings, array &$errors, string $name, string $command, bool $required = false): void
    {
        $process = Process::fromShellCommandline($command);
        $process->run();

        $output = $process->getOutput().$process->getErrorOutput();
        $lines = preg_split("/(\r\n|\n|\r)/", $output);
        $firstLine = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $firstLine = $line;
                break;
            }
        }

        if ($process->isSuccessful()) {
            $ok[] = "✔ $name: $firstLine";

            return;
        }

        $message = "✘ $name not found";
        $required ? $errors[] = $message : $warnings[] = $message;
    }

    /**
     * @param  list<string>  $ok
     * @param  list<string>  $warnings
     * @param  list<string>  $errors
     */
    private function flushChecks(SymfonyStyle $io, array $ok, array $warnings, array $errors = []): void
    {
        if ($ok !== []) {
            $io->success(implode("\n", $ok));
        }

        foreach ($warnings as $warning) {
            $io->warning($warning);
        }

        foreach ($errors as $error) {
            $io->error($error);
        }
    }
}
