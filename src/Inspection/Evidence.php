<?php

declare(strict_types=1);

namespace App\Inspection;

final class Evidence
{
    public function __construct(
        public readonly string $source,
        public readonly ?string $detail = null,
    ) {}

    /**
     * @return array{source: string, detail?: string}
     */
    public function toArray(): array
    {
        $payload = ['source' => $this->source];

        if ($this->detail !== null && $this->detail !== '') {
            $payload['detail'] = $this->detail;
        }

        return $payload;
    }
}
