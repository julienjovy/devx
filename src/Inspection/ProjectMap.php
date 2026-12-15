<?php

declare(strict_types=1);

namespace App\Inspection;

final class ProjectMap
{
    /**
     * @param  list<array{path: string, kind: string, parsed: bool}>  $manifests
     * @param  list<array{runtime: string, raw: string, source: string, kind: string}>  $versions
     * @param  list<array{name: string, source: string}>  $extensions
     * @param  list<array{name: string, package: string, source: string}>  $frameworks
     * @param  list<array{file: string, names: list<string>, determined: bool}>  $composes
     * @param  list<array{name: string, command: string, runner: string, source: string}>  $scripts
     * @param  list<array{id: string, command: ?string, source: string, isolates: bool}>  $tools
     * @param  list<array{directory: string, example: ?string, present: bool, missing: list<string>, compared: bool}>  $env
     * @param  list<array{path: string, kind: string}>  $skipped
     * @param  list<array{path: string, reason: string}>  $unread
     * @param  list<array{directory: string, composer: bool, npm: bool}>  $installed
     */
    public function __construct(
        public readonly string $root,
        public readonly array $manifests,
        public readonly array $versions,
        public readonly array $extensions,
        public readonly array $frameworks,
        public readonly array $composes,
        public readonly array $scripts,
        public readonly array $tools,
        public readonly array $env,
        public readonly array $skipped,
        public readonly array $unread,
        public readonly array $installed,
    ) {}

    public function hasSupportedManifest(): bool
    {
        foreach ($this->manifests as $manifest) {
            if (in_array($manifest['kind'], ['composer', 'npm'], true) && $manifest['parsed']) {
                return true;
            }
        }

        return false;
    }

    public function hasComposer(): bool
    {
        return $this->hasKind('composer');
    }

    public function hasNpm(): bool
    {
        return $this->hasKind('npm');
    }

    public function hasCompose(): bool
    {
        return $this->composes !== [];
    }

    /**
     * @return list<array{id: string, command: ?string, source: string, isolates: bool}>
     */
    public function isolatingTools(): array
    {
        return array_values(array_filter(
            $this->tools,
            static fn (array $tool): bool => $tool['isolates'],
        ));
    }

    public function declaredPackageManager(): ?string
    {
        foreach ($this->versions as $version) {
            if ($version['runtime'] !== 'packageManager') {
                continue;
            }

            if (preg_match('/^(npm|pnpm|yarn|bun)@/i', $version['raw'], $match) === 1) {
                return strtolower($match[1]);
            }

            return 'undetermined';
        }

        $locks = [];

        foreach ($this->manifests as $manifest) {
            if (in_array($manifest['kind'], ['npm-lock', 'pnpm-lock', 'yarn-lock'], true)) {
                $locks[] = $manifest['kind'];
            }
        }

        $locks = array_values(array_unique($locks));

        if (count($locks) > 1) {
            return 'undetermined';
        }

        return match ($locks[0] ?? null) {
            'npm-lock' => 'npm',
            'pnpm-lock' => 'pnpm',
            'yarn-lock' => 'yarn',
            default => $this->hasNpm() ? 'npm' : null,
        };
    }

    /**
     * @return list<array{name: string, command: string, runner: string, source: string}>
     */
    public function bootScripts(): array
    {
        return array_values(array_filter(
            $this->scripts,
            static fn (array $script): bool => in_array($script['name'], ['dev', 'start'], true),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'root' => $this->root,
            'manifests' => $this->manifests,
            'versions' => $this->versions,
            'extensions' => $this->extensions,
            'frameworks' => $this->frameworks,
            'composes' => $this->composes,
            'scripts' => $this->scripts,
            'tools' => $this->tools,
            'env' => $this->env,
            'skipped' => $this->skipped,
            'unread' => $this->unread,
            'installed' => $this->installed,
            'limit' => 'Parcours limité à la racine et à un niveau.',
        ];
    }

    private function hasKind(string $kind): bool
    {
        foreach ($this->manifests as $manifest) {
            if ($manifest['kind'] === $kind && $manifest['parsed']) {
                return true;
            }
        }

        return false;
    }
}
