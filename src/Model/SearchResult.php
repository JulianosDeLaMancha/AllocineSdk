<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class SearchResult
{
    /** @param array<string, mixed> $data type-specific fields, as returned by AlloCiné */
    public function __construct(
        public EntityType $type,
        public string $id,
        public string $label,
        public ?string $originalLabel,
        public ?string $thumbnailUrl,
        public array $data,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public static function fromApi(EntityType $type, array $payload): self
    {
        $data = $payload['data'] ?? [];

        return new self(
            $type,
            (string) $payload['entity_id'],
            $payload['label'],
            $payload['original_label'] ?? null,
            $data['thumbnail'] ?? null,
            $data,
        );
    }
}
