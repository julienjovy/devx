<?php

declare(strict_types=1);

namespace App\Inspection;

use InvalidArgumentException;

final class Finding
{
    /**
     * @param  list<Evidence>  $evidence
     */
    public function __construct(
        public readonly string $id,
        public readonly Severity $severity,
        public readonly bool $determined,
        public readonly string $message,
        public readonly array $evidence,
    ) {
        if ($this->determined && $this->evidence === []) {
            throw new InvalidArgumentException('Un constat déterminé exige une preuve.');
        }
    }

    public function blocks(): bool
    {
        return $this->determined && $this->severity === Severity::Blocker;
    }

    /**
     * @return array{id: string, severity: string, determined: bool, message: string, evidence: list<array{source: string, detail?: string}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'severity' => $this->severity->value,
            'determined' => $this->determined,
            'message' => $this->message,
            'evidence' => array_map(static fn (Evidence $item): array => $item->toArray(), $this->evidence),
        ];
    }
}
