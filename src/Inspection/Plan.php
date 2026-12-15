<?php

declare(strict_types=1);

namespace App\Inspection;

final class Plan
{
    /**
     * @param  list<Action>  $actions
     */
    public function __construct(
        public readonly array $actions,
        public readonly ?string $stoppedBecause,
        public readonly ?string $bootCommand,
        public readonly string $bootNote,
    ) {}

    /**
     * @return array{actions: list<array<string, mixed>>, stoppedBecause: ?string, bootCommand: ?string, bootNote: string}
     */
    public function toArray(): array
    {
        return [
            'actions' => array_map(static fn (Action $action): array => $action->toArray(), $this->actions),
            'stoppedBecause' => $this->stoppedBecause,
            'bootCommand' => $this->bootCommand,
            'bootNote' => $this->bootNote,
        ];
    }
}
