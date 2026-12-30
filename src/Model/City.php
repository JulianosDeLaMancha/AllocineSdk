<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class City
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $zip,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public static function fromApi(array $payload): self
    {
        return new self($payload['id'], $payload['name'], $payload['zip'] ?? null);
    }
}
