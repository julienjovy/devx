<?php

declare(strict_types=1);

namespace App\Inspection;

final class ComposeParser
{
    /**
     * @return array{names: list<string>, determined: bool}
     */
    public static function services(string $yaml): array
    {
        if (str_contains($yaml, "\t") || preg_match('/[&*][A-Za-z0-9_]/', $yaml) === 1) {
            return ['names' => [], 'determined' => false];
        }

        $lines = preg_split("/\r\n|\n|\r/", $yaml) ?: [];
        $start = null;

        foreach ($lines as $index => $line) {
            $stripped = self::stripComment($line);

            if (preg_match('/^services:\s*$/', $stripped) === 1) {
                $start = $index;
                break;
            }

            if (preg_match('/^services:\s+\S/', $stripped) === 1) {
                return ['names' => [], 'determined' => false];
            }
        }

        if ($start === null) {
            return ['names' => [], 'determined' => false];
        }

        $names = [];

        for ($index = $start + 1, $count = count($lines); $index < $count; $index++) {
            $raw = $lines[$index];
            $stripped = self::stripComment($raw);

            if ($stripped === '') {
                continue;
            }

            if (preg_match('/^\S/', $stripped) === 1) {
                break;
            }

            if (preg_match('/^  ([A-Za-z0-9][A-Za-z0-9_.-]*):\s*(.*)$/', rtrim($stripped), $match) !== 1) {
                if (preg_match('/^  \S/', $stripped) === 1) {
                    return ['names' => [], 'determined' => false];
                }

                continue;
            }

            $rest = trim($match[2]);

            if ($rest !== '' && ! str_starts_with($rest, '#')) {
                return ['names' => [], 'determined' => false];
            }

            $names[] = $match[1];
        }

        return ['names' => $names, 'determined' => true];
    }

    private static function stripComment(string $line): string
    {
        $out = '';
        $quote = null;
        $length = strlen($line);

        for ($index = 0; $index < $length; $index++) {
            $character = $line[$index];

            if ($quote === null && $character === '#') {
                break;
            }

            if ($quote === null && ($character === '"' || $character === "'")) {
                $quote = $character;
            } elseif ($quote === $character && ($index === 0 || $line[$index - 1] !== '\\')) {
                $quote = null;
            }

            $out .= $character;
        }

        return rtrim($out);
    }
}
