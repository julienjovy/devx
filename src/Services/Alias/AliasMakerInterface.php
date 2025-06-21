<?php

namespace App\Services\Alias;

use Symfony\Component\Console\Style\SymfonyStyle;

interface AliasMakerInterface
{
    public static function generateAliasFile(SymfonyStyle $io): void;
}
