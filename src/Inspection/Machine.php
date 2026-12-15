<?php

declare(strict_types=1);

namespace App\Inspection;

final class Machine
{
    /**
     * @param  list<string>  $phpModules
     */
    public function __construct(
        public readonly Runtime $php,
        public readonly Runtime $composer,
        public readonly Runtime $node,
        public readonly Runtime $npm,
        public readonly Runtime $docker,
        public readonly array $phpModules,
        public readonly bool $phpProbed,
        public readonly bool $nodeProbed,
        public readonly bool $dockerProbed,
    ) {}
}
