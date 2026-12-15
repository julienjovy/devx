<?php

declare(strict_types=1);

namespace App\Update;

use Symfony\Component\Console\Output\OutputInterface;

interface UpdateRunner
{
    public function composerBinary(): ?string;

    /**
     * @param  list<string>  $command
     */
    public function run(array $command, OutputInterface $output): int;
}
