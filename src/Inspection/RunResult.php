<?php

declare(strict_types=1);

namespace App\Inspection;

final class RunResult
{
    /**
     * @param  list<string>  $command
     */
    public function __construct(
        public readonly array $command,
        public readonly bool $started,
        public readonly bool $timedOut,
        public readonly int $exitCode,
        public readonly string $output,
    ) {}

    /**
     * @param  list<string>  $command
     */
    public static function ok(array $command, string $output, int $exitCode = 0): self
    {
        return new self($command, true, false, $exitCode, $output);
    }

    /**
     * @param  list<string>  $command
     */
    public static function missing(array $command): self
    {
        return new self($command, false, false, 127, '');
    }

    public function commandLine(): string
    {
        return implode(' ', $this->command);
    }
}
