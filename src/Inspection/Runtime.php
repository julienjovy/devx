<?php

declare(strict_types=1);

namespace App\Inspection;

final class Runtime
{
    public function __construct(
        public readonly string $command,
        public readonly bool $started,
        public readonly bool $timedOut,
        public readonly int $exitCode,
        public readonly ?string $version,
    ) {}

    public function found(): bool
    {
        return $this->started && ! $this->timedOut && $this->exitCode === 0 && $this->version !== null;
    }

    public static function absent(string $command): self
    {
        return new self($command, false, false, 127, null);
    }
}
