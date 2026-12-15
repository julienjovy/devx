<?php

namespace App\Commands;

use App\Services\Alias\AliasMakerInterface;
use App\Services\Alias\Maker\Docker\Docker;
use App\Services\Alias\Maker\Kubectl\Kubectl;
use App\Utils\Logo;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class AliasCommand extends Command
{
    protected static $defaultName = 'alias:all';

    public function __construct(string $name, protected string $mode)
    {
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setDescription("Alias for : {$this->mode}");
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {

        $io = new SymfonyStyle($input, $output);

        Logo::render($io, 'ALIAS');
        $managers = [
            Docker::class,
            Kubectl::class,
        ];

        switch ($this->mode) {
            case 'docker':
                Docker::generateAliasFile($io);
                break;
            case 'kubectl':
                Kubectl::generateAliasFile($io);
                break;
            case 'all':
                /* @var $manager AliasMakerInterface */
                foreach ($managers as $manager) {
                    $io->writeln(sprintf('<info>Generating aliases for %s</info>', $manager::getName()));
                    $manager::generateAliasFile($io);
                }
                break;
            default:
                $io->error(sprintf('Unknown alias mode "%s".', $this->mode));

                return Command::FAILURE;
        }

        return Command::SUCCESS;

    }
}
