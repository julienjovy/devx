<?php

declare(strict_types=1);

namespace App\Inspection;

final class Scanner
{
    private const MANIFEST_FILES = [
        'composer.json',
        'package.json',
        'pyproject.toml',
        'go.mod',
        'Cargo.toml',
    ];

    private const PHP_FRAMEWORKS = [
        'laravel/framework' => 'laravel',
        'symfony/framework-bundle' => 'symfony',
    ];

    private const JS_FRAMEWORKS = [
        'nuxt' => 'nuxt',
        'next' => 'next',
        'vue' => 'vue',
        'react' => 'react',
    ];

    public function scan(Workspace $workspace): ProjectMap
    {
        $directories = [''];

        foreach ($workspace->childDirectories() as $name) {
            $directories[] = $name;
        }

        $manifests = [];
        $versions = [];
        $extensions = [];
        $frameworks = [];
        $composes = [];
        $scripts = [];
        $tools = [];
        $env = [];
        $unread = [];
        $installed = [];

        foreach ($directories as $directory) {
            $this->readComposer($workspace, $directory, $manifests, $versions, $extensions, $frameworks, $scripts, $unread);
            $this->readNpm($workspace, $directory, $manifests, $versions, $frameworks, $scripts, $unread);
            $this->readPresence($workspace, $directory, $manifests);
            $this->readVersionFiles($workspace, $directory, $versions, $unread);
            $this->readCompose($workspace, $directory, $composes, $unread);
            $this->readTools($workspace, $directory, $tools);
            $report = $this->readEnv($workspace, $directory, $unread);
            $hasProject = $workspace->exists($this->join($directory, 'composer.json'))
                || $workspace->exists($this->join($directory, 'package.json'));

            if ($hasProject || $report['example'] !== null || $report['present']) {
                $env[] = $report;
            }

            if ($hasProject) {
                $installed[] = $this->readInstalled($workspace, $directory);
            }
        }

        return new ProjectMap(
            root: $workspace->root(),
            manifests: $manifests,
            versions: $versions,
            extensions: $extensions,
            frameworks: $frameworks,
            composes: $composes,
            scripts: $scripts,
            tools: $tools,
            env: $env,
            skipped: $this->skipped($workspace),
            unread: $unread,
            installed: $installed,
        );
    }

    /**
     * @param  list<array{path: string, kind: string, parsed: bool}>  $manifests
     * @param  list<array{runtime: string, raw: string, source: string, kind: string}>  $versions
     * @param  list<array{name: string, source: string}>  $extensions
     * @param  list<array{name: string, package: string, source: string}>  $frameworks
     * @param  list<array{name: string, command: string, runner: string, source: string}>  $scripts
     * @param  list<array{path: string, reason: string}>  $unread
     */
    private function readComposer(
        Workspace $workspace,
        string $directory,
        array &$manifests,
        array &$versions,
        array &$extensions,
        array &$frameworks,
        array &$scripts,
        array &$unread,
    ): void {
        $path = $this->join($directory, 'composer.json');

        if (! $workspace->exists($path)) {
            if ($workspace->exists($this->join($directory, 'composer.lock'))) {
                $manifests[] = ['path' => $this->join($directory, 'composer.lock'), 'kind' => 'composer-lock', 'parsed' => true];
            }

            return;
        }

        $raw = $workspace->read($path);

        if ($raw === null) {
            $manifests[] = ['path' => $path, 'kind' => 'composer', 'parsed' => false];
            $unread[] = ['path' => $path, 'reason' => 'illisible ou trop volumineux'];

            return;
        }

        $json = json_decode($raw, true);

        if (! is_array($json)) {
            $manifests[] = ['path' => $path, 'kind' => 'composer', 'parsed' => false];
            $unread[] = ['path' => $path, 'reason' => 'JSON invalide'];

            return;
        }

        $manifests[] = ['path' => $path, 'kind' => 'composer', 'parsed' => true];

        if ($workspace->exists($this->join($directory, 'composer.lock'))) {
            $manifests[] = ['path' => $this->join($directory, 'composer.lock'), 'kind' => 'composer-lock', 'parsed' => true];
        }

        foreach (['require', 'require-dev'] as $section) {
            $packages = $json[$section] ?? [];

            if (! is_array($packages)) {
                continue;
            }

            foreach ($packages as $name => $constraint) {
                if (! is_string($name) || ! is_string($constraint)) {
                    continue;
                }

                if ($name === 'php') {
                    $versions[] = [
                        'runtime' => 'php',
                        'raw' => $constraint,
                        'source' => $path,
                        'kind' => $section,
                    ];
                }

                if (str_starts_with($name, 'ext-')) {
                    $extensions[] = [
                        'name' => substr($name, 4),
                        'source' => $path.' '.$section.'.'.$name,
                    ];
                }

                if (isset(self::PHP_FRAMEWORKS[$name])) {
                    $frameworks[] = [
                        'name' => self::PHP_FRAMEWORKS[$name],
                        'package' => $name,
                        'source' => $path,
                    ];
                }
            }
        }

        if ($this->requiresPackage($json, 'laravel/sail')) {
            $scripts[] = [
                'name' => 'sail',
                'command' => 'vendor/bin/sail up -d',
                'runner' => 'sail',
                'source' => $path,
            ];
        }

        if ($this->requiresPackage($json, 'laravel/framework')) {
            $scripts[] = [
                'name' => 'artisan',
                'command' => 'php artisan',
                'runner' => 'laravel',
                'source' => $path.' laravel/framework',
            ];
        }

        $artisan = $this->join($directory, 'artisan');

        if ($workspace->exists($artisan) && ! $this->requiresPackage($json, 'laravel/framework')) {
            $scripts[] = [
                'name' => 'artisan',
                'command' => 'php artisan',
                'runner' => 'file',
                'source' => $artisan,
            ];
        }

        $console = $this->join($directory, 'bin/console');

        if ($workspace->exists($console)) {
            $scripts[] = [
                'name' => 'console',
                'command' => 'php bin/console',
                'runner' => 'file',
                'source' => $console,
            ];
        }

        $declared = $json['scripts'] ?? [];

        if (is_array($declared)) {
            foreach ($declared as $name => $command) {
                if (! is_string($name)) {
                    continue;
                }

                $scripts[] = [
                    'name' => $name,
                    'command' => $this->scriptCommand($command),
                    'runner' => 'composer',
                    'source' => $path.' scripts.'.$name,
                ];
            }
        }
    }

    /**
     * @param  list<array{path: string, kind: string, parsed: bool}>  $manifests
     * @param  list<array{runtime: string, raw: string, source: string, kind: string}>  $versions
     * @param  list<array{name: string, package: string, source: string}>  $frameworks
     * @param  list<array{name: string, command: string, runner: string, source: string}>  $scripts
     * @param  list<array{path: string, reason: string}>  $unread
     */
    private function readNpm(
        Workspace $workspace,
        string $directory,
        array &$manifests,
        array &$versions,
        array &$frameworks,
        array &$scripts,
        array &$unread,
    ): void {
        $path = $this->join($directory, 'package.json');

        if (! $workspace->exists($path)) {
            return;
        }

        $raw = $workspace->read($path);

        if ($raw === null) {
            $manifests[] = ['path' => $path, 'kind' => 'npm', 'parsed' => false];
            $unread[] = ['path' => $path, 'reason' => 'illisible ou trop volumineux'];

            return;
        }

        $json = json_decode($raw, true);

        if (! is_array($json)) {
            $manifests[] = ['path' => $path, 'kind' => 'npm', 'parsed' => false];
            $unread[] = ['path' => $path, 'reason' => 'JSON invalide'];

            return;
        }

        $manifests[] = ['path' => $path, 'kind' => 'npm', 'parsed' => true];

        foreach ([
            'package-lock.json' => 'npm-lock',
            'pnpm-lock.yaml' => 'pnpm-lock',
            'yarn.lock' => 'yarn-lock',
        ] as $file => $kind) {
            $lock = $this->join($directory, $file);

            if ($workspace->exists($lock)) {
                $manifests[] = ['path' => $lock, 'kind' => $kind, 'parsed' => true];
            }
        }

        $engines = $json['engines'] ?? [];

        if (is_array($engines) && isset($engines['node']) && is_string($engines['node'])) {
            $versions[] = [
                'runtime' => 'node',
                'raw' => $engines['node'],
                'source' => $path,
                'kind' => 'engines',
            ];
        }

        if (isset($json['packageManager']) && is_string($json['packageManager'])) {
            $versions[] = [
                'runtime' => 'packageManager',
                'raw' => $json['packageManager'],
                'source' => $path,
                'kind' => 'packageManager',
            ];
        }

        $dependencies = [];

        foreach (['dependencies', 'devDependencies'] as $section) {
            if (is_array($json[$section] ?? null)) {
                $dependencies += $json[$section];
            }
        }

        foreach (self::JS_FRAMEWORKS as $package => $name) {
            if (array_key_exists($package, $dependencies)) {
                $frameworks[] = [
                    'name' => $name,
                    'package' => $package,
                    'source' => $path,
                ];
            }
        }

        $declared = $json['scripts'] ?? [];

        if (is_array($declared)) {
            foreach ($declared as $name => $command) {
                if (! is_string($name) || ! is_string($command)) {
                    continue;
                }

                $scripts[] = [
                    'name' => $name,
                    'command' => $this->clip($command),
                    'runner' => 'npm',
                    'source' => $path.' scripts.'.$name,
                ];
            }
        }
    }

    /**
     * @param  list<array{path: string, kind: string, parsed: bool}>  $manifests
     */
    private function readPresence(Workspace $workspace, string $directory, array &$manifests): void
    {
        $seen = [];

        foreach ([
            'pyproject.toml' => 'python',
            'go.mod' => 'go',
            'Cargo.toml' => 'rust',
            'Makefile' => 'makefile',
            'makefile' => 'makefile',
            'Taskfile.yml' => 'taskfile',
            'Taskfile.yaml' => 'taskfile',
        ] as $file => $kind) {
            $path = $this->join($directory, $file);

            if (! $workspace->exists($path)) {
                continue;
            }

            $resolved = $workspace->resolve($path);
            $real = $resolved === null ? false : realpath($resolved);
            $key = $real === false ? $path : $real;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $manifests[] = ['path' => $path, 'kind' => $kind, 'parsed' => true];
        }
    }

    /**
     * @param  list<array{runtime: string, raw: string, source: string, kind: string}>  $versions
     * @param  list<array{path: string, reason: string}>  $unread
     */
    private function readVersionFiles(Workspace $workspace, string $directory, array &$versions, array &$unread): void
    {
        foreach ([
            '.php-version' => 'php',
            '.nvmrc' => 'node',
            '.node-version' => 'node',
            '.python-version' => 'python',
        ] as $file => $runtime) {
            $path = $this->join($directory, $file);

            if (! $workspace->exists($path)) {
                continue;
            }

            $raw = $workspace->read($path);

            if ($raw === null) {
                $unread[] = ['path' => $path, 'reason' => 'illisible ou trop volumineux'];
                continue;
            }

            $line = '';

            foreach (preg_split("/\r\n|\n|\r/", $raw) ?: [] as $candidate) {
                $candidate = trim($candidate);

                if ($candidate !== '' && ! str_starts_with($candidate, '#') && ! str_starts_with($candidate, '//')) {
                    $line = $candidate;
                    break;
                }
            }

            if ($line === '') {
                $unread[] = ['path' => $path, 'reason' => 'aucune version écrite'];
                continue;
            }

            $versions[] = [
                'runtime' => $runtime,
                'raw' => $line,
                'source' => $path,
                'kind' => 'file',
            ];
        }
    }

    /**
     * @param  list<array{file: string, names: list<string>, determined: bool}>  $composes
     * @param  list<array{path: string, reason: string}>  $unread
     */
    private function readCompose(Workspace $workspace, string $directory, array &$composes, array &$unread): void
    {
        foreach (['compose.yaml', 'compose.yml', 'docker-compose.yml', 'docker-compose.yaml'] as $file) {
            $path = $this->join($directory, $file);

            if (! $workspace->exists($path)) {
                continue;
            }

            $raw = $workspace->read($path);

            if ($raw === null) {
                $composes[] = ['file' => $path, 'names' => [], 'determined' => false];
                $unread[] = ['path' => $path, 'reason' => 'illisible ou trop volumineux'];
                continue;
            }

            $parsed = ComposeParser::services($raw);
            $composes[] = [
                'file' => $path,
                'names' => $parsed['names'],
                'determined' => $parsed['determined'],
            ];
        }
    }

    /**
     * @param  list<array{id: string, command: ?string, source: string, isolates: bool}>  $tools
     */
    private function readTools(Workspace $workspace, string $directory, array &$tools): void
    {
        $markers = [
            ['.ddev', true, 'ddev', 'ddev start', true],
            ['.devcontainer', true, 'devcontainer', null, true],
            ['mise.toml', false, 'mise', 'mise install', true],
            ['.tool-versions', false, 'tool-versions', null, true],
            ['devbox.json', false, 'devbox', 'devbox shell', true],
            ['devenv.nix', false, 'devenv', 'devenv shell', true],
            ['symfony.lock', false, 'symfony-cli', 'symfony serve', false],
        ];

        foreach ($markers as [$file, $directoryMarker, $id, $command, $isolates]) {
            $path = $this->join($directory, $file);
            $present = $directoryMarker ? $workspace->isDirectory($path) : $workspace->exists($path);

            if ($present) {
                $tools[] = [
                    'id' => $id,
                    'command' => $command,
                    'source' => $path,
                    'isolates' => $isolates,
                ];
            }
        }

        $sail = $this->join($directory, 'vendor/bin/sail');

        if ($workspace->exists($sail)) {
            $tools[] = [
                'id' => 'sail',
                'command' => 'vendor/bin/sail up -d',
                'source' => $sail,
                'isolates' => true,
            ];
        }

        $composer = $this->join($directory, 'composer.json');
        $raw = $workspace->exists($composer) ? $workspace->read($composer) : null;
        $json = is_string($raw) ? json_decode($raw, true) : null;

        if (is_array($json) && $this->requiresPackage($json, 'laravel/sail') && ! $workspace->exists($sail)) {
            $tools[] = [
                'id' => 'sail',
                'command' => 'vendor/bin/sail up -d',
                'source' => $composer.' laravel/sail',
                'isolates' => true,
            ];
        }

    }

    /**
     * @param  list<array{path: string, reason: string}>  $unread
     * @return array{directory: string, example: ?string, present: bool, missing: list<string>, compared: bool}
     */
    private function readEnv(Workspace $workspace, string $directory, array &$unread): array
    {
        $example = null;

        foreach (['.env.example', '.env.dist'] as $file) {
            $path = $this->join($directory, $file);

            if ($workspace->exists($path)) {
                $example = $path;
                break;
            }
        }

        $envPath = $this->join($directory, '.env');
        $present = $workspace->exists($envPath);

        if ($example === null) {
            return [
                'directory' => $directory === '' ? '.' : $directory,
                'example' => null,
                'present' => $present,
                'missing' => [],
                'compared' => false,
            ];
        }

        $exampleRaw = $workspace->read($example);

        if ($exampleRaw === null) {
            $unread[] = ['path' => $example, 'reason' => 'illisible ou trop volumineux'];

            return [
                'directory' => $directory === '' ? '.' : $directory,
                'example' => $example,
                'present' => $present,
                'missing' => [],
                'compared' => false,
            ];
        }

        $expected = EnvKeys::names($exampleRaw);

        if (! $present) {
            return [
                'directory' => $directory === '' ? '.' : $directory,
                'example' => $example,
                'present' => false,
                'missing' => $expected,
                'compared' => true,
            ];
        }

        $envRaw = $workspace->read($envPath);

        if ($envRaw === null) {
            $unread[] = ['path' => $envPath, 'reason' => 'illisible ou trop volumineux'];

            return [
                'directory' => $directory === '' ? '.' : $directory,
                'example' => $example,
                'present' => true,
                'missing' => [],
                'compared' => false,
            ];
        }

        $defined = EnvKeys::names($envRaw);
        unset($envRaw);

        return [
            'directory' => $directory === '' ? '.' : $directory,
            'example' => $example,
            'present' => true,
            'missing' => array_values(array_diff($expected, $defined)),
            'compared' => true,
        ];
    }

    /**
     * @return array{directory: string, composer: bool, npm: bool}
     */
    private function readInstalled(Workspace $workspace, string $directory): array
    {
        return [
            'directory' => $directory === '' ? '.' : $directory,
            'composer' => $workspace->exists($this->join($directory, 'vendor/autoload.php')),
            'npm' => $workspace->isDirectory($this->join($directory, 'node_modules')),
        ];
    }

    /**
     * @return list<array{path: string, kind: string}>
     */
    private function skipped(Workspace $workspace): array
    {
        $skipped = [];

        foreach ($workspace->childDirectories() as $child) {
            foreach ($workspace->childDirectories($child) as $grandchild) {
                foreach (self::MANIFEST_FILES as $file) {
                    $path = $child.'/'.$grandchild.'/'.$file;

                    if ($workspace->exists($path)) {
                        $skipped[] = ['path' => $path, 'kind' => 'non parcouru'];
                    }
                }
            }
        }

        return $skipped;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function requiresPackage(array $json, string $package): bool
    {
        foreach (['require', 'require-dev'] as $section) {
            $packages = $json[$section] ?? [];

            if (is_array($packages) && array_key_exists($package, $packages)) {
                return true;
            }
        }

        return false;
    }

    private function scriptCommand(mixed $command): string
    {
        if (is_string($command)) {
            return $this->clip($command);
        }

        if (! is_array($command)) {
            return '';
        }

        $parts = [];

        foreach ($command as $part) {
            if (is_string($part)) {
                $parts[] = $part;
            }
        }

        return $this->clip(implode(' ; ', $parts));
    }

    private function clip(string $value): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        if (strlen($value) <= 180) {
            return $value;
        }

        return substr($value, 0, 177).'...';
    }

    private function join(string $directory, string $file): string
    {
        if ($directory === '') {
            return $file;
        }

        return $directory.'/'.$file;
    }
}
