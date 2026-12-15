<?php

declare(strict_types=1);

namespace App\Inspection;

enum Severity: string
{
    case Blocker = 'blocker';
    case Warning = 'warning';
    case Info = 'info';
}
