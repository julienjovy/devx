<?php

declare(strict_types=1);

namespace App\Inspection;

final class Pipeline
{
    public function __construct(private readonly ProcessRunner $processes) {}

    public static function native(): self
    {
        return new self(new SymfonyProcessRunner());
    }

    public function map(string $path): ProjectMap
    {
        return (new Scanner())->scan(Workspace::open($path));
    }

    public function inspect(string $path): Inspection
    {
        $map = $this->map($path);
        $machine = (new MachineProbe($this->processes))->probe($map);
        $findings = (new Comparator())->compare($map, $machine);
        $plan = (new Planner())->plan($map, $findings);

        return new Inspection($map, $findings, $plan);
    }
}
