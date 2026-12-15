<?php

declare(strict_types=1);

namespace App\Inspection;

interface ProcessRunner
{
    /**
     * @param  list<string>  $command
     */
    public function run(array $command, float $timeout = 3.0): RunResult;
}
