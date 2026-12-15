<?php

declare(strict_types=1);

namespace App\Inspection;

final class Comparator
{
    /**
     * @return list<Finding>
     */
    public function compare(ProjectMap $map, Machine $machine): array
    {
        $findings = [];
        $isolating = $map->isolatingTools();

        if ($isolating !== []) {
            foreach ($isolating as $tool) {
                $findings[] = new Finding(
                    'tool.'.$tool['id'],
                    Severity::Info,
                    true,
                    $this->toolMessage($tool),
                    [new Evidence($tool['source'], $tool['command'] ?? 'commande non déterminée')],
                );
            }

            if (count($isolating) > 1) {
                $findings[] = new Finding(
                    'tool.conflict',
                    Severity::Warning,
                    true,
                    'Plusieurs outils d\'environnement sont présents. DevX ne choisit pas.',
                    array_map(
                        static fn (array $tool): Evidence => new Evidence($tool['source'], $tool['id']),
                        $isolating,
                    ),
                );
            }
        } else {
            $this->comparePhp($map, $machine, $findings);
            $this->compareNode($map, $machine, $findings);
            $this->compareDocker($map, $machine, $findings);
        }

        $this->compareEnv($map, $findings);
        $this->compareUndiagnosed($map, $findings);

        if ($map->manifests === [] && $map->tools === [] && $map->versions === [] && $map->composes === []) {
            $findings[] = new Finding(
                'manifest.none',
                Severity::Info,
                true,
                'Pas de manifest reconnu.',
                [new Evidence('.', 'parcours limité à la racine et à un niveau')],
            );
        }

        return $findings;
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function comparePhp(ProjectMap $map, Machine $machine, array &$findings): void
    {
        $constraints = $this->constraints($map, 'php');
        $needsPhp = $map->hasComposer() || $constraints !== [];

        if (! $needsPhp) {
            return;
        }

        if (! $machine->phpProbed || ! $machine->php->found()) {
            $findings[] = new Finding(
                'php.missing',
                Severity::Blocker,
                true,
                'PHP est absent du PATH, ou sa version n\'a pas pu être lue.',
                [new Evidence($this->phpSource($map), 'php -v')],
            );

            return;
        }

        $parsed = [];

        foreach ($constraints as $constraint) {
            $rule = $constraint['kind'] === 'file'
                ? VersionConstraint::parseVersionFile($constraint['raw'])
                : VersionConstraint::parse($constraint['raw']);

            if ($rule === null) {
                $findings[] = new Finding(
                    'php.unparsed',
                    Severity::Info,
                    false,
                    'Contrainte PHP non comparée : '.$constraint['raw'],
                    [new Evidence($constraint['source'], $constraint['raw'])],
                );
                continue;
            }

            $parsed[] = [$constraint, $rule];
            $ok = $rule->matches($machine->php->version ?? '');

            $findings[] = new Finding(
                'php.version',
                $ok === true ? Severity::Info : Severity::Blocker,
                $ok !== null,
                $ok === true
                    ? 'PHP '.$machine->php->version.' satisfait '.$constraint['raw'].'.'
                    : ($ok === false
                        ? 'PHP '.$machine->php->version.' ne satisfait pas '.$constraint['raw'].'.'
                        : 'Version PHP non comparée.'),
                [
                    new Evidence($constraint['source'], $constraint['raw']),
                    new Evidence('php -v', (string) $machine->php->version),
                ],
            );
        }

        $this->conflict('php.conflict', 'php', $parsed, $findings);

        if ($map->hasComposer() && ! $machine->composer->found()) {
            $findings[] = new Finding(
                'composer.missing',
                Severity::Blocker,
                true,
                'Composer est absent du PATH.',
                [new Evidence($this->composerSource($map), 'composer -V')],
            );
        }

        if ($machine->php->found()) {
            $seen = [];

            foreach ($map->extensions as $extension) {
                $name = strtolower($extension['name']);

                if (isset($seen[$name])) {
                    continue;
                }

                $seen[$name] = true;

                if (! in_array($name, $machine->phpModules, true)) {
                    $findings[] = new Finding(
                        'php.extension',
                        Severity::Blocker,
                        true,
                        'Extension PHP absente : '.$extension['name'].'.',
                        [
                            new Evidence($extension['source'], 'ext-'.$extension['name']),
                            new Evidence('php -m', 'module '.$extension['name'].' absent'),
                        ],
                    );
                }
            }
        }
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function compareNode(ProjectMap $map, Machine $machine, array &$findings): void
    {
        $constraints = $this->constraints($map, 'node');
        $needsNode = $map->hasNpm() || $constraints !== [];

        if (! $needsNode) {
            return;
        }

        if (! $machine->nodeProbed || ! $machine->node->found()) {
            $findings[] = new Finding(
                'node.missing',
                Severity::Blocker,
                true,
                'Node est absent du PATH, ou sa version n\'a pas pu être lue.',
                [new Evidence($this->nodeSource($map), 'node -v')],
            );
        } else {
            foreach ($constraints as $constraint) {
                $rule = $constraint['kind'] === 'file'
                    ? VersionConstraint::parseVersionFile($constraint['raw'])
                    : VersionConstraint::parse($constraint['raw']);

                if ($rule === null) {
                    $findings[] = new Finding(
                        'node.unparsed',
                        Severity::Info,
                        false,
                        'Contrainte Node non comparée : '.$constraint['raw'],
                        [new Evidence($constraint['source'], $constraint['raw'])],
                    );
                    continue;
                }

                $ok = $rule->matches($machine->node->version ?? '');
                $findings[] = new Finding(
                    'node.version',
                    $ok === true ? Severity::Info : Severity::Blocker,
                    $ok !== null,
                    $ok === true
                        ? 'Node '.$machine->node->version.' satisfait '.$constraint['raw'].'.'
                        : ($ok === false
                            ? 'Node '.$machine->node->version.' ne satisfait pas '.$constraint['raw'].'.'
                            : 'Version Node non comparée.'),
                    [
                        new Evidence($constraint['source'], $constraint['raw']),
                        new Evidence('node -v', (string) $machine->node->version),
                    ],
                );
            }
        }

        foreach ($map->versions as $version) {
            if ($version['runtime'] !== 'packageManager') {
                continue;
            }

            $findings[] = new Finding(
                'node.packageManager',
                Severity::Info,
                true,
                'Gestionnaire déclaré : '.$version['raw'].'. DevX ne l\'invoque pas.',
                [new Evidence($version['source'], $version['raw'])],
            );
        }

        if ($map->declaredPackageManager() === 'undetermined') {
            $findings[] = new Finding(
                'node.manager',
                Severity::Info,
                false,
                'Gestionnaire Node non départagé.',
                [new Evidence('package.json', 'lockfiles ou packageManager')],
            );
        }

        if ($machine->node->found() && $map->declaredPackageManager() === 'npm' && ! $machine->npm->found()) {
            $findings[] = new Finding(
                'npm.missing',
                Severity::Blocker,
                true,
                'npm est absent du PATH.',
                [new Evidence($this->nodeSource($map), 'npm -v')],
            );
        }
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function compareDocker(ProjectMap $map, Machine $machine, array &$findings): void
    {
        if (! $map->hasCompose() || ! $machine->dockerProbed) {
            return;
        }

        $source = $map->composes[0]['file'];

        if (! $machine->docker->started || $machine->docker->timedOut || $machine->docker->exitCode !== 0) {
            $findings[] = new Finding(
                'docker.daemon',
                Severity::Warning,
                true,
                $machine->docker->started
                    ? 'Un Compose est présent et le daemon Docker ne répond pas.'
                    : 'Un Compose est présent et Docker est absent du PATH.',
                [new Evidence($source, 'docker version')],
            );

            return;
        }

        $detail = $machine->docker->version ?? 'réponse sans version';
        $findings[] = new Finding(
            'docker.daemon',
            Severity::Info,
            true,
            'Le daemon Docker répond.',
            [new Evidence($source, 'docker version '.$detail)],
        );
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function compareEnv(ProjectMap $map, array &$findings): void
    {
        foreach ($map->env as $report) {
            if ($report['example'] === null) {
                $findings[] = new Finding(
                    'env.no_example',
                    Severity::Info,
                    true,
                    'Pas d\'exemple, comparaison impossible.',
                    [new Evidence($report['directory'], '.env.example ou .env.dist absent')],
                );
                continue;
            }

            if (! $report['compared'] || $report['missing'] === []) {
                continue;
            }

            $names = $report['missing'];
            $extra = 0;

            if (count($names) > 40) {
                $extra = count($names) - 40;
                $names = array_slice($names, 0, 40);
            }

            $message = 'Clés absentes de .env : '.implode(', ', $names).'.';

            if ($extra > 0) {
                $message .= ' Et '.$extra.' autres.';
            }

            $findings[] = new Finding(
                'env.missing',
                Severity::Warning,
                true,
                $message,
                [new Evidence($report['example'], implode(', ', $names))],
            );
        }
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function compareUndiagnosed(ProjectMap $map, array &$findings): void
    {
        foreach ($map->manifests as $manifest) {
            $message = match ($manifest['kind']) {
                'python' => $manifest['path'].' vu, diagnostic Python non disponible.',
                'go' => $manifest['path'].' vu, diagnostic Go non disponible.',
                'rust' => $manifest['path'].' vu, diagnostic Rust non disponible.',
                'makefile' => 'Makefile présent, cibles non lues.',
                'taskfile' => 'Taskfile présent, cibles non lues.',
                default => null,
            };

            if ($message === null) {
                continue;
            }

            $findings[] = new Finding(
                'manifest.'.$manifest['kind'],
                Severity::Info,
                true,
                $message,
                [new Evidence($manifest['path'])],
            );
        }

        foreach ($map->versions as $version) {
            if ($version['runtime'] !== 'python') {
                continue;
            }

            $findings[] = new Finding(
                'manifest.python',
                Severity::Info,
                true,
                $version['source'].' vu, diagnostic Python non disponible.',
                [new Evidence($version['source'], $version['raw'])],
            );
        }

        foreach ($map->unread as $file) {
            $findings[] = new Finding(
                'file.unread',
                Severity::Info,
                false,
                $file['path'].' non lu : '.$file['reason'].'.',
                [new Evidence($file['path'], $file['reason'])],
            );
        }

        foreach ($map->skipped as $file) {
            $findings[] = new Finding(
                'scan.skipped',
                Severity::Info,
                false,
                'Non parcouru : '.$file['path'].'.',
                [new Evidence($file['path'], 'au-delà d\'un niveau')],
            );
        }

        foreach ($map->composes as $compose) {
            if ($compose['determined']) {
                $detail = $compose['names'] === []
                    ? 'aucun service'
                    : implode(', ', $compose['names']);
                $findings[] = new Finding(
                    'compose.services',
                    Severity::Info,
                    true,
                    'Services Compose : '.$detail.'.',
                    [new Evidence($compose['file'], $detail)],
                );
                continue;
            }

            $findings[] = new Finding(
                'compose.services',
                Severity::Info,
                false,
                'Compose présent, services non déterminés.',
                [new Evidence($compose['file'], 'parse non tenté jusqu\'au bout')],
            );
        }
    }

    /**
     * @return list<array{runtime: string, raw: string, source: string, kind: string}>
     */
    private function constraints(ProjectMap $map, string $runtime): array
    {
        return array_values(array_filter(
            $map->versions,
            static fn (array $version): bool => $version['runtime'] === $runtime,
        ));
    }

    /**
     * @param  list<array{0: array{runtime: string, raw: string, source: string, kind: string}, 1: VersionConstraint}>  $parsed
     * @param  list<Finding>  $findings
     */
    private function conflict(string $id, string $runtime, array $parsed, array &$findings): void
    {
        $count = count($parsed);

        for ($left = 0; $left < $count; $left++) {
            for ($right = $left + 1; $right < $count; $right++) {
                if ($parsed[$left][1]->overlaps($parsed[$right][1])) {
                    continue;
                }

                $findings[] = new Finding(
                    $id,
                    Severity::Warning,
                    true,
                    'Contraintes '.$runtime.' incompatibles. DevX ne choisit pas.',
                    [
                        new Evidence($parsed[$left][0]['source'], $parsed[$left][0]['raw']),
                        new Evidence($parsed[$right][0]['source'], $parsed[$right][0]['raw']),
                    ],
                );

                return;
            }
        }
    }

    /**
     * @param  array{id: string, command: ?string, source: string, isolates: bool}  $tool
     */
    private function toolMessage(array $tool): string
    {
        if ($tool['id'] === 'tool-versions') {
            return 'Ce dépôt a un .tool-versions. L\'outil (mise ou asdf) n\'est pas départagé. Commande suivante non déterminée.';
        }

        $label = match ($tool['id']) {
            'ddev' => 'DDEV',
            'sail' => 'Sail',
            'devcontainer' => 'un Dev Container',
            'mise' => 'mise',
            'devbox' => 'Devbox',
            'devenv' => 'devenv',
            default => $tool['id'],
        };

        if ($tool['command'] === null) {
            return 'Ce dépôt utilise '.$label.'. Diagnostic hôte limité. Commande suivante non déterminée.';
        }

        return 'Ce dépôt utilise '.$label.'. Diagnostic hôte limité. Commande suivante : `'.$tool['command'].'`.';
    }

    private function phpSource(ProjectMap $map): string
    {
        foreach ($map->manifests as $manifest) {
            if ($manifest['kind'] === 'composer') {
                return $manifest['path'];
            }
        }

        foreach ($map->versions as $version) {
            if ($version['runtime'] === 'php') {
                return $version['source'];
            }
        }

        return '.';
    }

    private function composerSource(ProjectMap $map): string
    {
        foreach ($map->manifests as $manifest) {
            if ($manifest['kind'] === 'composer') {
                return $manifest['path'];
            }
        }

        return 'composer.json';
    }

    private function nodeSource(ProjectMap $map): string
    {
        foreach ($map->manifests as $manifest) {
            if ($manifest['kind'] === 'npm') {
                return $manifest['path'];
            }
        }

        foreach ($map->versions as $version) {
            if ($version['runtime'] === 'node') {
                return $version['source'];
            }
        }

        return '.';
    }
}
