<?php

declare(strict_types=1);

namespace App\Inspection;

final class Planner
{
    private const STOP_IDS = [
        'php.missing',
        'php.version',
        'php.unparsed',
        'composer.missing',
        'node.missing',
        'node.version',
        'node.unparsed',
        'npm.missing',
    ];

    /**
     * @param  list<Finding>  $findings
     */
    public function plan(ProjectMap $map, array $findings): Plan
    {
        [$bootCommand, $bootNote] = $this->boot($map);
        $isolating = $map->isolatingTools();

        if (count($isolating) > 1) {
            return new Plan(
                $this->toolActions($isolating),
                'Plusieurs outils d\'environnement. DevX ne choisit pas.',
                $bootCommand,
                $bootNote,
            );
        }

        if (count($isolating) === 1) {
            return new Plan(
                $this->toolActions($isolating),
                $isolating[0]['command'] === null ? 'Commande suivante non déterminée.' : null,
                $bootCommand,
                $bootNote,
            );
        }

        $stop = $this->stop($findings);

        if ($stop !== null) {
            $reason = $stop->message;

            if (str_starts_with($stop->id, 'php.')) {
                $reason .= ' DevX ne propose pas de télécharger PHP.';
            }

            return new Plan([], $reason, $bootCommand, $bootNote);
        }

        $actions = [];

        foreach ($map->tools as $tool) {
            if ($tool['id'] !== 'symfony-cli' || $tool['command'] === null) {
                continue;
            }

            $actions[] = new Action(
                $tool['command'],
                'symfony',
                'read',
                false,
                'Commande de l\'outil déjà présent. DevX ne la lance pas.',
                [new Evidence($tool['source'])],
            );
        }

        foreach ($map->env as $report) {
            if ($report['example'] === null || $report['present']) {
                continue;
            }

            $target = ($report['directory'] === '.' ? '' : $report['directory'].'/').'.env';
            $actions[] = new Action(
                $this->copyCommand($report['example'], $target),
                'humain',
                'write-env',
                false,
                'Écrit .env. DevX ne copie pas le fichier.',
                [new Evidence($report['example'], 'fichier absent : '.$target)],
            );
        }

        foreach ($map->installed as $installed) {
            $directory = $installed['directory'];
            $composer = $directory === '.' ? 'composer.json' : $directory.'/composer.json';

            if (! $installed['composer'] && $this->parsedManifest($map, $composer, 'composer')) {
                $command = $directory === '.'
                    ? 'composer install'
                    : 'composer install --working-dir='.$directory;
                $note = 'DevX ne lance pas cette commande. Les scripts Composer ne seront pas lancés par DevX.';

                if (! $this->parsedManifest($map, $directory === '.' ? 'composer.lock' : $directory.'/composer.lock', 'composer-lock')) {
                    $note .= ' Pas de composer.lock : l\'installation peut écrire le lock.';
                }

                $actions[] = new Action(
                    $command,
                    'composer',
                    'write-dependencies',
                    true,
                    $note,
                    [new Evidence($composer)],
                );
            }

            $package = $directory === '.' ? 'package.json' : $directory.'/package.json';

            if ($installed['npm'] || ! $this->parsedManifest($map, $package, 'npm')) {
                continue;
            }

            $actions[] = $this->nodeAction($map, $directory, $package);
        }

        foreach ($map->composes as $compose) {
            $actions[] = new Action(
                'docker compose -f '.$compose['file'].' up -d',
                'docker',
                'start-containers',
                false,
                'Démarre des conteneurs. DevX ne lance pas cette commande.',
                [new Evidence($compose['file'])],
            );
        }

        return new Plan($actions, null, $bootCommand, $bootNote);
    }

    /**
     * @param  list<array{id: string, command: ?string, source: string, isolates: bool}>  $tools
     * @return list<Action>
     */
    private function toolActions(array $tools): array
    {
        $actions = [];

        foreach ($tools as $tool) {
            $actions[] = new Action(
                $tool['command'],
                $tool['id'],
                $tool['command'] === null ? 'unknown' : 'read',
                false,
                $tool['command'] === null
                    ? 'Outil détecté, commande non déterminée. DevX ne choisit pas et ne lance rien.'
                    : 'Commande de l\'outil déjà présent. DevX ne la lance pas.',
                [new Evidence($tool['source'], $tool['id'])],
            );
        }

        return $actions;
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function stop(array $findings): ?Finding
    {
        foreach ($findings as $finding) {
            if (! in_array($finding->id, self::STOP_IDS, true)) {
                continue;
            }

            if ($finding->blocks() || ! $finding->determined) {
                return $finding;
            }
        }

        return null;
    }

    private function nodeAction(ProjectMap $map, string $directory, string $package): Action
    {
        $manager = $map->declaredPackageManager();
        $prefix = $directory === '.' ? '' : ' --prefix '.$directory;
        $evidence = [new Evidence($package)];

        if ($manager === 'undetermined' || $manager === null) {
            return new Action(
                null,
                'npm',
                'unknown',
                false,
                'Commande d\'installation Node non déterminée.',
                $evidence,
            );
        }

        if ($manager !== 'npm') {
            $command = $directory === '.'
                ? $manager.' install'
                : $manager.' install --dir '.$directory;

            return new Action(
                $command,
                $manager,
                'write-dependencies',
                false,
                'Gestionnaire déclaré. DevX ne l\'invoque pas.',
                $evidence,
            );
        }

        $lock = $directory === '.' ? 'package-lock.json' : $directory.'/package-lock.json';

        if ($this->parsedManifest($map, $lock, 'npm-lock')) {
            return new Action(
                'npm ci'.$prefix,
                'npm',
                'write-dependencies',
                true,
                'DevX ne lance pas cette commande.',
                [new Evidence($lock)],
            );
        }

        return new Action(
            'npm install'.$prefix,
            'npm',
            'write-dependencies',
            false,
            'Pas de package-lock.json : cette commande peut modifier le lock. DevX ne la lance pas.',
            $evidence,
        );
    }

    private function parsedManifest(ProjectMap $map, string $path, string $kind): bool
    {
        foreach ($map->manifests as $manifest) {
            if ($manifest['path'] === $path && $manifest['kind'] === $kind && $manifest['parsed']) {
                return true;
            }
        }

        return false;
    }

    private function copyCommand(string $source, string $target): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'Copy-Item '.str_replace('/', '\\', $source).' '.str_replace('/', '\\', $target);
        }

        return 'cp '.$source.' '.$target;
    }

    /**
     * @return array{0: ?string, 1: string}
     */
    private function boot(ProjectMap $map): array
    {
        $scripts = $map->bootScripts();

        if ($scripts === []) {
            return [null, 'Pas de commande de boot identifiée.'];
        }

        $commands = array_map(static fn (array $script): string => $script['command'], $scripts);

        return [implode(' | ', $commands), 'Scripts de boot déjà écrits. DevX ne les lance pas.'];
    }
}
