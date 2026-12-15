<?php

declare(strict_types=1);

namespace App\Inspection;

final class MachineProbe
{
    public function __construct(private readonly ProcessRunner $runner) {}

    public function probe(ProjectMap $map): Machine
    {
        $isolated = $map->isolatingTools() !== [];
        $php = Runtime::absent('php -v');
        $composer = Runtime::absent('composer -V');
        $node = Runtime::absent('node -v');
        $npm = Runtime::absent('npm -v');
        $docker = Runtime::absent('docker version');
        $modules = [];
        $phpProbed = false;
        $nodeProbed = false;
        $dockerProbed = false;

        if (! $isolated && ($map->hasComposer() || $this->hasRuntime($map, 'php'))) {
            $phpProbed = true;
            $php = $this->runtime(['php', '-v'], VersionConstraint::phpVersion(...));

            if ($php->found()) {
                $modules = $this->modules($this->runner->run(['php', '-m']));
            }
        }

        if (! $isolated && $map->hasComposer()) {
            $composer = $this->runtime(['composer', '-V'], VersionConstraint::composerVersion(...));
        }

        if (! $isolated && ($map->hasNpm() || $this->hasRuntime($map, 'node'))) {
            $nodeProbed = true;
            $node = $this->runtime(['node', '-v'], VersionConstraint::nodeVersion(...));
        }

        if (! $isolated && $map->hasNpm() && $map->declaredPackageManager() === 'npm') {
            $npm = $this->runtime(['npm', '-v'], VersionConstraint::nodeVersion(...));
        }

        if (! $isolated && $map->hasCompose()) {
            $dockerProbed = true;
            $result = $this->runner->run(['docker', 'version']);
            $version = VersionConstraint::nodeVersion($result->output);
            $docker = new Runtime(
                $result->commandLine(),
                $result->started,
                $result->timedOut,
                $result->exitCode,
                $version,
            );
        }

        return new Machine($php, $composer, $node, $npm, $docker, $modules, $phpProbed, $nodeProbed, $dockerProbed);
    }

    /**
     * @param  list<string>  $command
     * @param  callable(string): ?string  $version
     */
    private function runtime(array $command, callable $version): Runtime
    {
        $result = $this->runner->run($command);

        return new Runtime(
            $result->commandLine(),
            $result->started,
            $result->timedOut,
            $result->exitCode,
            $result->started ? $version($result->output) : null,
        );
    }

    /**
     * @return list<string>
     */
    private function modules(RunResult $result): array
    {
        if (! $result->started || $result->exitCode !== 0) {
            return [];
        }

        $modules = [];

        foreach (preg_split("/\r\n|\n|\r/", $result->output) ?: [] as $line) {
            $line = strtolower(trim($line));

            if ($line === '' || str_starts_with($line, '[')) {
                continue;
            }

            $modules[] = $line;
        }

        return $modules;
    }

    private function hasRuntime(ProjectMap $map, string $runtime): bool
    {
        foreach ($map->versions as $version) {
            if ($version['runtime'] === $runtime) {
                return true;
            }
        }

        return false;
    }
}
