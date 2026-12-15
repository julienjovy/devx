<?php

use App\Inspection\ComposeParser;
use App\Inspection\EnvKeys;
use App\Inspection\MachineProbe;
use App\Inspection\Pipeline;
use App\Inspection\ProcessRunner;
use App\Inspection\RunResult;
use App\Inspection\Scanner;
use App\Inspection\SymfonyProcessRunner;
use App\Inspection\VersionConstraint;
use App\Inspection\Workspace;

it('parse les contraintes utiles et refuse le reste', function () {
    $caret = VersionConstraint::parse('^8.2');
    expect($caret)->not->toBeNull()
        ->and($caret->matches('8.2.0'))->toBeTrue()
        ->and($caret->matches('8.3.30'))->toBeTrue()
        ->and($caret->matches('8.1.99'))->toBeFalse()
        ->and($caret->matches('9.0.0'))->toBeFalse();

    $range = VersionConstraint::parse('>=8.1 <8.4');
    expect($range->matches('8.3.12'))->toBeTrue()
        ->and($range->matches('8.4.0'))->toBeFalse();

    $wild = VersionConstraint::parse('8.2.*');
    expect($wild->matches('8.2.9'))->toBeTrue()
        ->and($wild->matches('8.3.0'))->toBeFalse();

    $node = VersionConstraint::parse('>=18');
    expect($node->matches('20.11.0'))->toBeTrue()
        ->and($node->matches('17.9.0'))->toBeFalse();

    expect(VersionConstraint::parse('8.1 - 8.4'))->toBeNull()
        ->and(VersionConstraint::parse('^8.2 || >=8.3 <8.4'))->not->toBeNull();

    $file = VersionConstraint::parseVersionFile("8.3\n");
    expect($file->matches('8.3.12'))->toBeTrue()
        ->and($file->matches('8.4.0'))->toBeFalse()
        ->and($file->overlaps($caret))->toBeTrue()
        ->and($file->overlaps(VersionConstraint::parseVersionFile('8.1')))->toBeFalse();
});

it('ne garde que les noms de clés', function () {
    $names = EnvKeys::names("APP_KEY=super-secret-value\nexport DB_PASSWORD=\"s3cret\"\n# TOKEN=hidden\n");

    expect($names)->toBe(['APP_KEY', 'DB_PASSWORD'])
        ->and(implode(' ', $names))->not->toContain('super-secret');
});

it('nomme les services d un compose simple et se tait sinon', function () {
    $simple = ComposeParser::services("services:\n  web:\n    image: nginx\n  db:\n    image: postgres\n");
    expect($simple['determined'])->toBeTrue()
        ->and($simple['names'])->toBe(['web', 'db']);

    $anchor = ComposeParser::services("services:\n  web:\n    image: &base nginx\n");
    expect($anchor['determined'])->toBeFalse()
        ->and($anchor['names'])->toBe([]);
});

it('refuse de sortir du projet', function () {
    $root = devx_fixture(['composer.json' => '{"require":{"php":"^8.3"}}']);
    $workspace = Workspace::open($root);

    expect($workspace->read('../composer.json'))->toBeNull()
        ->and($workspace->read('composer.json'))->toContain('^8.3');
});

it('ne cree aucun fichier en scannant', function () {
    $root = devx_fixture([
        'composer.json' => '{"require":{"php":"^8.2","laravel/framework":"^11.0"}}',
        '.env.example' => "APP_KEY=super-secret-value\n",
    ]);
    $before = devx_tree($root);

    $map = (new Scanner())->scan(Workspace::open($root));
    $json = json_encode($map->toArray());

    expect(devx_tree($root))->toBe($before)
        ->and($json)->not->toContain('super-secret-value')
        ->and($map->frameworks[0]['name'])->toBe('laravel');
});

it('diagnose un laravel et deux machines sur la meme fixture', function () {
    $root = devx_fixture([
        'composer.json' => json_encode([
            'require' => ['php' => '^8.3', 'laravel/framework' => '^11.0', 'ext-pdo' => '*'],
            'scripts' => ['dev' => 'php artisan serve'],
        ]),
        '.env.example' => "APP_KEY=\nAPP_ENV=local\n",
    ]);

    $low = inspect_with($root, [
        'php -v' => "PHP 8.2.1 (cli)\n",
        'php -m' => "PDO\nmbstring\n",
        'composer -V' => "Composer version 2.7.1\n",
    ]);
    $high = inspect_with($root, [
        'php -v' => "PHP 8.3.12 (cli)\n",
        'php -m' => "PDO\nmbstring\n",
        'composer -V' => "Composer version 2.7.1\n",
    ]);

    expect($low->exitCode())->toBe(1)
        ->and($high->exitCode())->toBe(0);

    $withoutVersion = static function (array $findings): array {
        return array_values(array_filter(
            $findings,
            static fn (array $finding): bool => $finding['id'] !== 'php.version',
        ));
    };

    $lowJson = array_map(static fn ($finding) => $finding->toArray(), $low->findings);
    $highJson = array_map(static fn ($finding) => $finding->toArray(), $high->findings);

    expect($withoutVersion($lowJson))->toBe($withoutVersion($highJson))
        ->and(json_encode($lowJson))->not->toBe(json_encode($highJson))
        ->and(json_encode($highJson))->toContain('APP_KEY')
        ->and(json_encode($highJson))->not->toContain('super-secret');

    $commands = array_map(static fn ($action) => $action->command, $high->plan->actions);
    $composer = array_values(array_filter(
        $high->plan->actions,
        static fn ($action): bool => $action->command === 'composer install',
    ));

    expect($commands)->toContain('composer install')
        ->and($composer[0]->note)->toContain('scripts Composer')
        ->and($high->plan->bootCommand)->toBe('php artisan serve')
        ->and($commands)->not->toContain('php artisan migrate');
});

it('montre deux contraintes php sans proposer de telechargement', function () {
    $root = devx_fixture([
        'composer.json' => '{"require":{"php":"8.1.27","symfony/framework-bundle":"5.4.0"}}',
        '.php-version' => "8.3\n",
        'bin/console' => "#!/usr/bin/env php\n",
    ]);

    $inspection = inspect_with($root, [
        'php -v' => "PHP 8.3.12 (cli)\n",
        'php -m' => "core\n",
        'composer -V' => "Composer version 2.7.1\n",
    ]);

    $ids = array_map(static fn ($finding) => $finding->id, $inspection->findings);

    expect($ids)->toContain('php.version')
        ->and($ids)->toContain('php.conflict')
        ->and($inspection->plan->stoppedBecause)->toContain('ne propose pas de télécharger PHP')
        ->and($inspection->plan->actions)->toBe([]);
});

it('nomme les services et propose compose sans le lancer', function () {
    $root = devx_fixture([
        'package.json' => json_encode([
            'engines' => ['node' => '>=18'],
            'scripts' => ['test' => 'echo ok'],
        ]),
        'package-lock.json' => '{"lockfileVersion":3}',
        'compose.yaml' => "services:\n  web:\n    image: nginx\n  db:\n    image: postgres\n",
    ]);

    $inspection = inspect_with($root, [
        'node -v' => "v20.11.0\n",
        'npm -v' => "10.2.4\n",
        'docker version' => "Client:\n Version: 27.0.3\nServer:\n Version: 27.0.3\n",
    ]);

    expect($inspection->map->composes[0]['names'])->toBe(['web', 'db'])
        ->and($inspection->plan->bootNote)->toBe('Pas de commande de boot identifiée.');

    $commands = array_map(static fn ($action) => $action->command, $inspection->plan->actions);
    expect($commands)->toContain('docker compose -f compose.yaml up -d')
        ->and($commands)->toContain('npm ci');
});

it('laisse un depot python sans bloquant', function () {
    $root = devx_fixture(['pyproject.toml' => "[project]\nname='demo'\n"]);
    $inspection = (new Pipeline(new ScriptedRunner([])))->inspect($root);
    $json = json_encode(array_map(static fn ($finding) => $finding->toArray(), $inspection->findings));

    expect($inspection->exitCode())->toBe(0)
        ->and($json)->toContain('diagnostic Python non disponible')
        ->and($json)->not->toContain('uv sync');
});

it('met ddev en premier et n installe pas composer', function () {
    $root = devx_fixture([
        'composer.json' => '{"require":{"php":"^8.2","laravel/framework":"^11.0"}}',
        '.ddev/config.yaml' => "type: laravel\n",
    ]);
    $runner = new ScriptedRunner([]);
    $inspection = (new Pipeline($runner))->inspect($root);

    expect($runner->calls)->toBe([])
        ->and($inspection->plan->actions[0]->command)->toBe('ddev start')
        ->and(array_map(static fn ($action) => $action->command, $inspection->plan->actions))->not->toContain('composer install');
});

it('ne choisit pas entre ddev et sail', function () {
    $root = devx_fixture([
        'composer.json' => '{"require":{"php":"^8.3","laravel/sail":"^1.0"}}',
        '.ddev/config.yaml' => "type: laravel\n",
    ]);
    $inspection = (new Pipeline(new ScriptedRunner([])))->inspect($root);
    $commands = array_map(static fn ($action) => $action->command, $inspection->plan->actions);

    expect($inspection->plan->stoppedBecause)->toContain('ne choisit pas')
        ->and($commands)->toContain('ddev start')
        ->and($commands)->toContain('vendor/bin/sail up -d')
        ->and($commands)->not->toContain('composer install');
});

it('lit le php reel du PATH', function () {
    $runtime = (new MachineProbe(new SymfonyProcessRunner()))->probe(
        (new Scanner())->scan(Workspace::open(devx_fixture([
            'composer.json' => '{"require":{"php":"^8.0"}}',
        ]))),
    );

    expect($runtime->php->found())->toBeTrue()
        ->and($runtime->php->version)->toMatch('/^\d+\.\d+\.\d+$/');
})->group('integration');

function inspect_with(string $root, array $outputs): App\Inspection\Inspection
{
    $map = [];

    foreach ($outputs as $command => $output) {
        $argv = explode(' ', $command);
        $map[implode("\0", $argv)] = RunResult::ok($argv, $output);
    }

    return (new Pipeline(new ScriptedRunner($map)))->inspect($root);
}

final class ScriptedRunner implements ProcessRunner
{
    public array $calls = [];

    public function __construct(private array $map) {}

    public function run(array $command, float $timeout = 3.0): RunResult
    {
        $this->calls[] = $command;
        $key = implode("\0", $command);

        return $this->map[$key] ?? RunResult::missing($command);
    }
}
