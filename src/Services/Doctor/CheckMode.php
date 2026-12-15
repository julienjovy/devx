<?php

namespace App\Services\Doctor;

use Symfony\Component\Console\Input\InputInterface;

enum CheckMode
{
    case SYSTEM;
    case PROJECT;
    case ALL;

    public static function fromInput(InputInterface $input): self
    {
        $system = (bool) $input->getOption('system');
        $project = (bool) $input->getOption('project');

        if ($input->getOption('all') || ($system && $project)) {
            return self::ALL;
        }
        if ($system) {
            return self::SYSTEM;
        }
        if ($project) {
            return self::PROJECT;
        }

        return self::ALL;
    }
}
