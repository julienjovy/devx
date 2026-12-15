<?php

use App\Utils\Shell;

it('can run doctor command', function () {
    $root = devx_fixture([
        'composer.json' => '{"require":{"php":">=8.0"}}',
    ]);
    $process = new Symfony\Component\Process\Process([PHP_BINARY, 'bin/devx', 'doctor', '--json', $root]);
    $process->run();

    expect($process->isSuccessful())->toBeTrue();
    expect($process->getOutput())->toContain('"command": "doctor"');
});

it('detects php version', function () {
    $output = Shell::runVersionCommand('php -v');
    expect($output)->toBeString();
    expect($output)->toContain('PHP');
});
