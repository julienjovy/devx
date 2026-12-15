<?php

declare(strict_types=1);

namespace App\Commands;

use App\Inspection\Pipeline;
use App\Inspection\Renderer;
use InvalidArgumentException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ScanCommand extends Command
{
    public function __construct(private readonly ?Pipeline $pipeline = null)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('scan')
            ->setDescription('Carte en lecture seule du dépôt : manifests, versions, outils déjà présents.')
            ->addArgument('path', InputArgument::OPTIONAL, 'Répertoire du projet')
            ->addOption('json', null, InputOption::VALUE_NONE, 'Sortie JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $map = $this->pipeline()->map($this->directory($input));
        } catch (InvalidArgumentException $exception) {
            $output->getErrorOutput()->writeln($exception->getMessage());

            return 1;
        }

        if ($input->getOption('json')) {
            $output->writeln(Renderer::json([
                'command' => 'scan',
                'map' => $map->toArray(),
            ]));

            return 0;
        }

        $output->write(Renderer::scan($map));

        return 0;
    }

    private function pipeline(): Pipeline
    {
        return $this->pipeline ?? Pipeline::native();
    }

    private function directory(InputInterface $input): string
    {
        $path = $input->getArgument('path');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        $cwd = getcwd();

        if ($cwd === false) {
            throw new InvalidArgumentException('Répertoire courant introuvable.');
        }

        return $cwd;
    }
}
