<?php

declare(strict_types=1);

namespace App\Inspection;

final class Inspection
{
    /**
     * @param  list<Finding>  $findings
     */
    public function __construct(
        public readonly ProjectMap $map,
        public readonly array $findings,
        public readonly Plan $plan,
    ) {}

    public function exitCode(): int
    {
        foreach ($this->findings as $finding) {
            if ($finding->blocks()) {
                return 1;
            }
        }

        return 0;
    }
}
