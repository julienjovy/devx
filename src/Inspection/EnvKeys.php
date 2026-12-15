<?php

declare(strict_types=1);

namespace App\Inspection;

final class EnvKeys
{
    /**
     * Noms seuls. La valeur à droite du signe égal n'est jamais conservée.
     *
     * @return list<string>
     */
    public static function names(string $contents): array
    {
        $names = [];

        foreach (preg_split("/\r\n|\n|\r/", $contents) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=/', $line, $match) !== 1) {
                continue;
            }

            $names[] = $match[1];
        }

        return array_values(array_unique($names));
    }
}
