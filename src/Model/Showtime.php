<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class Showtime
{
    /**
     * @param string       $version     "ORIGINAL", "DUBBED"…
     * @param list<string> $projections "DIGITAL"…
     * @param list<string> $tags        "Localization.Subtitle.French"…
     */
    public function __construct(
        public int $id,
        /** Local time of the theater: AlloCiné sends no offset, Europe/Paris is assumed. */
        public \DateTimeImmutable $startsAt,
        public string $version,
        public array $projections,
        public array $tags,
        public bool $isPreview,
        public ?string $bookingUrl,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public static function fromApi(array $payload): self
    {
        // The "default" provider links to the theater itself, the others go through an affiliate relay.
        $urls = [];
        foreach ($payload['data']['ticketing'] ?? [] as $ticketing) {
            $urls[$ticketing['provider']] ??= $ticketing['urls'][0] ?? null;
        }

        return new self(
            $payload['internalId'],
            new \DateTimeImmutable($payload['startsAt'], new \DateTimeZone('Europe/Paris')),
            $payload['diffusionVersion'],
            $payload['projection'] ?? [],
            $payload['tags'] ?? [],
            $payload['isPreview'] ?? false,
            $urls['default'] ?? array_values(array_filter($urls))[0] ?? null,
        );
    }

    /**
     * @param array<string, list<array<string, mixed>>> $groups showtimes keyed by version group
     *
     * @return list<self> sorted by start time
     */
    public static function listFromApi(array $groups): array
    {
        $showtimes = array_map(self::fromApi(...), array_merge(...array_values($groups)));
        usort($showtimes, static fn (self $a, self $b) => $a->startsAt <=> $b->startsAt);

        return $showtimes;
    }
}
