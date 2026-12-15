<?php

declare(strict_types=1);

namespace App\Inspection;

/**
 * Sous-ensemble des contraintes Composer et npm.
 * Une expression illisible n'est pas interprétée à moitié : parse() rend null.
 */
final class VersionConstraint
{
    /**
     * @param  list<list<array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}>>  $branches
     */
    private function __construct(private readonly array $branches) {}

    public static function parse(string $expression): ?self
    {
        $expression = trim($expression);

        if ($expression === '' || str_contains($expression, '@') || str_contains($expression, '!=')) {
            return null;
        }

        if (preg_match('/\d\s*-\s*\d/', $expression) === 1 || preg_match('/\d-[A-Za-z]/', $expression) === 1) {
            return null;
        }

        $or = preg_split('/\s*\|\|\s*/', $expression);

        if ($or === false) {
            return null;
        }

        $branches = [];

        foreach ($or as $part) {
            $part = trim($part);

            if ($part === '') {
                return null;
            }

            $atoms = preg_split('/\s*,\s*|\s+/', $part);

            if ($atoms === false) {
                return null;
            }

            $intervals = [];

            foreach ($atoms as $atom) {
                if ($atom === '') {
                    continue;
                }

                $interval = self::atom($atom);

                if ($interval === null) {
                    return null;
                }

                $intervals[] = $interval;
            }

            if ($intervals === []) {
                return null;
            }

            $branches[] = $intervals;
        }

        return new self($branches);
    }

    public static function parseVersionFile(string $contents): ?self
    {
        foreach (preg_split("/\r\n|\n|\r/", $contents) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '//')) {
                continue;
            }

            if (preg_match('/^(\d+)\.(\d+)\.(\d+)$/', $line, $match) === 1) {
                $point = [(int) $match[1], (int) $match[2], (int) $match[3]];

                return new self([[
                    ['min' => [$point, true], 'max' => [$point, true]],
                ]]);
            }

            if (preg_match('/^(\d+)\.(\d+)$/', $line, $match) === 1) {
                $major = (int) $match[1];
                $minor = (int) $match[2];

                return new self([[
                    ['min' => [[$major, $minor, 0], true], 'max' => [[$major, $minor + 1, 0], false]],
                ]]);
            }

            if (preg_match('/^(\d+)$/', $line, $match) === 1) {
                $major = (int) $match[1];

                return new self([[
                    ['min' => [[$major, 0, 0], true], 'max' => [[$major + 1, 0, 0], false]],
                ]]);
            }

            return null;
        }

        return null;
    }

    public function matches(string $version): ?bool
    {
        $point = self::point($version);

        if ($point === null) {
            return null;
        }

        foreach ($this->branches as $branch) {
            $ok = true;

            foreach ($branch as $interval) {
                if (! self::contains($interval, $point)) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                return true;
            }
        }

        return false;
    }

    public function overlaps(self $other): bool
    {
        foreach ($this->branches as $left) {
            foreach ($other->branches as $right) {
                $interval = ['min' => null, 'max' => null];
                $possible = true;

                foreach (array_merge($left, $right) as $candidate) {
                    $interval = self::intersect($interval, $candidate);

                    if ($interval === null) {
                        $possible = false;
                        break;
                    }
                }

                if ($possible && $interval !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function phpVersion(string $output): ?string
    {
        if (preg_match('/PHP (\d+\.\d+\.\d+)/', $output, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    public static function nodeVersion(string $output): ?string
    {
        if (preg_match('/v?(\d+\.\d+\.\d+)/', $output, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    public static function composerVersion(string $output): ?string
    {
        if (preg_match('/Composer version (\d+\.\d+\.\d+)/', $output, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    /**
     * @return array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}|null
     */
    private static function atom(string $atom): ?array
    {
        if ($atom === '*' || strcasecmp($atom, 'x') === 0) {
            return ['min' => null, 'max' => null];
        }

        if (preg_match('/^(?<op>\^|~|>=|<=|>|<|=)?(?<maj>\d+)(?:\.(?<min>\d+))?(?:\.(?<pat>\d+))?(?:\.(?<wild>x|\*))?$/i', $atom, $match) !== 1) {
            return null;
        }

        $operator = $match['op'] ?? '';
        $wild = ($match['wild'] ?? '') !== '';
        $major = (int) $match['maj'];
        $minor = ($match['min'] ?? '') === '' ? null : (int) $match['min'];
        $patch = ($match['pat'] ?? '') === '' ? null : (int) $match['pat'];

        if ($wild && ($operator !== '' || $patch !== null)) {
            return null;
        }

        if ($wild) {
            if ($minor === null) {
                return ['min' => [[$major, 0, 0], true], 'max' => [[$major + 1, 0, 0], false]];
            }

            return ['min' => [[$major, $minor, 0], true], 'max' => [[$major, $minor + 1, 0], false]];
        }

        $point = [$major, $minor ?? 0, $patch ?? 0];

        if ($operator === '' || $operator === '=') {
            return ['min' => [$point, true], 'max' => [$point, true]];
        }

        if ($operator === '>=') {
            return ['min' => [$point, true], 'max' => null];
        }

        if ($operator === '>') {
            return ['min' => [$point, false], 'max' => null];
        }

        if ($operator === '<=') {
            return ['min' => null, 'max' => [$point, true]];
        }

        if ($operator === '<') {
            return ['min' => null, 'max' => [$point, false]];
        }

        if ($operator === '^') {
            if ($major === 0 && ($minor ?? 0) === 0) {
                $upper = [0, 0, ($patch ?? 0) + 1];
            } elseif ($major === 0) {
                $upper = [0, ($minor ?? 0) + 1, 0];
            } else {
                $upper = [$major + 1, 0, 0];
            }

            return ['min' => [$point, true], 'max' => [$upper, false]];
        }

        if ($operator === '~') {
            if ($patch !== null) {
                $upper = [$major, ($minor ?? 0) + 1, 0];
            } elseif ($minor !== null) {
                $upper = [$major, $minor + 1, 0];
            } else {
                $upper = [$major + 1, 0, 0];
            }

            return ['min' => [$point, true], 'max' => [$upper, false]];
        }

        return null;
    }

    /**
     * @return array{0: int, 1: int, 2: int}|null
     */
    private static function point(string $version): ?array
    {
        $version = ltrim(trim($version), 'vV');

        if (preg_match('/^(\d+)\.(\d+)\.(\d+)/', $version, $match) !== 1) {
            return null;
        }

        return [(int) $match[1], (int) $match[2], (int) $match[3]];
    }

    /**
     * @param  array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}  $interval
     * @param  array{0: int, 1: int, 2: int}  $point
     */
    private static function contains(array $interval, array $point): bool
    {
        if ($interval['min'] !== null) {
            $cmp = self::compare($point, $interval['min'][0]);

            if ($cmp < 0 || ($cmp === 0 && $interval['min'][1] === false)) {
                return false;
            }
        }

        if ($interval['max'] !== null) {
            $cmp = self::compare($point, $interval['max'][0]);

            if ($cmp > 0 || ($cmp === 0 && $interval['max'][1] === false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}  $left
     * @param  array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}  $right
     * @return array{min: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}, max: ?array{0: array{0: int, 1: int, 2: int}, 1: bool}}|null
     */
    private static function intersect(array $left, array $right): ?array
    {
        $min = self::tighterMin($left['min'], $right['min']);
        $max = self::tighterMax($left['max'], $right['max']);

        if ($min !== null && $max !== null) {
            $cmp = self::compare($min[0], $max[0]);

            if ($cmp > 0 || ($cmp === 0 && (! $min[1] || ! $max[1]))) {
                return null;
            }
        }

        return ['min' => $min, 'max' => $max];
    }

    /**
     * @param  ?array{0: array{0: int, 1: int, 2: int}, 1: bool}  $left
     * @param  ?array{0: array{0: int, 1: int, 2: int}, 1: bool}  $right
     * @return ?array{0: array{0: int, 1: int, 2: int}, 1: bool}
     */
    private static function tighterMin(?array $left, ?array $right): ?array
    {
        if ($left === null) {
            return $right;
        }

        if ($right === null) {
            return $left;
        }

        $cmp = self::compare($left[0], $right[0]);

        if ($cmp > 0) {
            return $left;
        }

        if ($cmp < 0) {
            return $right;
        }

        return [$left[0], $left[1] && $right[1]];
    }

    /**
     * @param  ?array{0: array{0: int, 1: int, 2: int}, 1: bool}  $left
     * @param  ?array{0: array{0: int, 1: int, 2: int}, 1: bool}  $right
     * @return ?array{0: array{0: int, 1: int, 2: int}, 1: bool}
     */
    private static function tighterMax(?array $left, ?array $right): ?array
    {
        if ($left === null) {
            return $right;
        }

        if ($right === null) {
            return $left;
        }

        $cmp = self::compare($left[0], $right[0]);

        if ($cmp < 0) {
            return $left;
        }

        if ($cmp > 0) {
            return $right;
        }

        return [$left[0], $left[1] && $right[1]];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $left
     * @param  array{0: int, 1: int, 2: int}  $right
     */
    private static function compare(array $left, array $right): int
    {
        return $left <=> $right;
    }
}
