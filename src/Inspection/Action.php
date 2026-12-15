<?php

declare(strict_types=1);

namespace App\Inspection;

final class Action
{
    /**
     * @param  list<Evidence>  $evidence
     */
    public function __construct(
        public readonly ?string $command,
        public readonly string $tool,
        public readonly string $effect,
        public readonly bool $acceptedLater,
        public readonly string $note,
        public readonly array $evidence,
    ) {}

    /**
     * @return array{command: ?string, tool: string, effect: string, acceptedLater: bool, note: string, evidence: list<array{source: string, detail?: string}>}
     */
    public function toArray(): array
    {
        return [
            'command' => $this->command,
            'tool' => $this->tool,
            'effect' => $this->effect,
            'acceptedLater' => $this->acceptedLater,
            'note' => $this->note,
            'evidence' => array_map(static fn (Evidence $item): array => $item->toArray(), $this->evidence),
        ];
    }
}
