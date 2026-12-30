<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class Movie
{
    /**
     * @param list<string> $genres
     * @param list<string> $directors
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $originalTitle,
        public ?string $synopsis,
        public ?int $runtimeMinutes,
        public ?int $productionYear,
        public array $genres,
        public array $directors,
        public ?string $posterUrl,
        public ?float $userRating,
        public ?float $pressRating,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public static function fromApi(array $payload): self
    {
        $directors = [];
        foreach ($payload['credits'] ?? [] as $credit) {
            if ('DIRECTOR' === ($credit['position']['name'] ?? null)) {
                $directors[] = trim(($credit['person']['firstName'] ?? '').' '.($credit['person']['lastName'] ?? ''));
            }
        }

        return new self(
            $payload['internalId'],
            $payload['title'],
            $payload['originalTitle'] ?? null,
            $payload['synopsis'] ?? null,
            self::parseRuntime($payload['runtime'] ?? null),
            $payload['data']['productionYear'] ?? null,
            array_column($payload['genres'] ?? [], 'translate'),
            $directors,
            $payload['poster']['url'] ?? null,
            $payload['stats']['userRating']['score'] ?? null,
            $payload['stats']['pressReview']['score'] ?? null,
        );
    }

    /** AlloCiné sends "1h 43min". */
    private static function parseRuntime(?string $runtime): ?int
    {
        if (!preg_match('/^(?:(\d+)h)?\s*(?:(\d+)min)?$/', $runtime ?? '', $matches)) {
            return null;
        }

        return ((int) ($matches[1] ?? 0) * 60 + (int) ($matches[2] ?? 0)) ?: null;
    }
}
