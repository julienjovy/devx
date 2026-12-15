<?php

declare(strict_types=1);

namespace App\Inspection;

use InvalidArgumentException;

final class Workspace
{
    private const SKIPPED_DIRECTORIES = ['.git', 'vendor', 'node_modules'];

    private function __construct(private readonly string $root) {}

    public static function open(string $path): self
    {
        $real = realpath($path);

        if ($real === false || ! is_dir($real)) {
            throw new InvalidArgumentException('Répertoire introuvable : '.$path);
        }

        return new self($real);
    }

    public function root(): string
    {
        return $this->root;
    }

    public function exists(string $relative): bool
    {
        $path = $this->resolve($relative);

        return $path !== null && file_exists($path);
    }

    public function isDirectory(string $relative): bool
    {
        $path = $this->resolve($relative);

        if ($path === null || ! is_dir($path)) {
            return false;
        }

        $real = realpath($path);

        return $real !== false && $this->inside($real);
    }

    public function read(string $relative, int $maxBytes = 1_048_576): ?string
    {
        $path = $this->resolve($relative);

        if ($path === null || ! is_file($path)) {
            return null;
        }

        $real = realpath($path);

        if ($real === false || ! $this->inside($real)) {
            return null;
        }

        $size = filesize($real);

        if ($size === false || $size > $maxBytes) {
            return null;
        }

        $data = file_get_contents($real, false, null, 0, $maxBytes);

        return $data === false ? null : $data;
    }

    /**
     * @return list<string>
     */
    public function childDirectories(string $relative = ''): array
    {
        $path = $relative === '' ? $this->root : $this->resolve($relative);

        if ($path === null || ! is_dir($path)) {
            return [];
        }

        $real = realpath($path);

        if ($real === false || ! $this->inside($real)) {
            return [];
        }

        $names = [];

        foreach (scandir($real) ?: [] as $name) {
            if ($name === '.' || $name === '..' || str_starts_with($name, '.') || in_array($name, self::SKIPPED_DIRECTORIES, true)) {
                continue;
            }

            $child = $real.DIRECTORY_SEPARATOR.$name;

            if (! is_dir($child)) {
                continue;
            }

            $childReal = realpath($child);

            if ($childReal !== false && $this->inside($childReal)) {
                $names[] = $name;
            }
        }

        sort($names);

        return $names;
    }

    public function resolve(string $relative): ?string
    {
        $relative = str_replace('\\', '/', $relative);

        if ($relative === '' || str_contains($relative, "\0")) {
            return $this->root;
        }

        $parts = [];

        foreach (explode('/', $relative) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                return null;
            }

            $parts[] = $part;
        }

        if ($parts === []) {
            return $this->root;
        }

        return $this->root.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $parts);
    }

    private function inside(string $real): bool
    {
        return $real === $this->root || str_starts_with($real, $this->root.DIRECTORY_SEPARATOR);
    }
}
