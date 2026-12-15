<?php

use App\Commands\UpdateCommand;
use App\Update\UpdateRunner;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

it('asks composer to update the global package', function () {
    $runner = new RecordingUpdateRunner('composer');
    $tester = new CommandTester(new UpdateCommand($runner));

    expect($tester->execute([]))->toBe(0)
        ->and($runner->commands)->toBe([[
            'composer',
            'global',
            'update',
            'julienjovy/devx',
            '--with-dependencies',
            '--no-interaction',
        ]])
        ->and($tester->getDisplay())->toContain('global install of julienjovy/devx');
});

it('stops when composer is not on PATH', function () {
    $runner = new RecordingUpdateRunner(null);
    $tester = new CommandTester(new UpdateCommand($runner));

    expect($tester->execute([]))->toBe(1)
        ->and($runner->commands)->toBe([])
        ->and($tester->getDisplay())->toContain('Composer was not found on PATH.');
});

final class RecordingUpdateRunner implements UpdateRunner
{
    /** @var list<list<string>> */
    public array $commands = [];

    public function __construct(private readonly ?string $binary) {}

    public function composerBinary(): ?string
    {
        return $this->binary;
    }

    public function run(array $command, OutputInterface $output): int
    {
        $this->commands[] = $command;
        $output->writeln('Nothing to modify');

        return 0;
    }
}
