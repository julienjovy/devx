<?php

namespace App\Services\Doctor;

class ProjectScanner
{
    /**
     * Check if a file exists.
     */
    public static function fileExists(string $file): bool
    {
        return file_exists($file);
    }

    /**
     * Check if a dir exists.
     */
    public static function dirExists(string $dir): bool
    {
        return is_dir($dir);
    }

    /**
     * Check if a path is writable.
     */
    public static function isWritable(string $path): bool
    {
        return is_writable($path);
    }

    /**
     * Read a JSON manifest. A missing file is an empty manifest, not an error.
     *
     * @return array{data: array<string, mixed>, invalid: bool}
     */
    public static function readJson(string $file): array
    {
        if (! self::fileExists($file)) {
            return ['data' => [], 'invalid' => false];
        }

        try {
            $decoded = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['data' => [], 'invalid' => true];
        }

        if (! is_array($decoded)) {
            return ['data' => [], 'invalid' => true];
        }

        return ['data' => $decoded, 'invalid' => false];
    }
}
