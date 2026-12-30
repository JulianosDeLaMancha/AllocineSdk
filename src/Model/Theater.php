<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class Theater
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $city,
        public ?string $zip,
        /** Only filled by movie showtimes, not by the location search. */
        public ?string $address,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public static function fromApi(array $payload): self
    {
        return new self(
            $payload['internalId'],
            trim($payload['name']),
            $payload['location']['city'] ?? null,
            $payload['location']['zip'] ?? null,
            $payload['location']['address'] ?? null,
        );
    }
}
