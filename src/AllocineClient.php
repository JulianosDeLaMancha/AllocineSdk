<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Xylis\AllocineSdk\Exception\AllocineException;
use Xylis\AllocineSdk\Model\City;
use Xylis\AllocineSdk\Model\EntityType;
use Xylis\AllocineSdk\Model\LocationResult;
use Xylis\AllocineSdk\Model\Movie;
use Xylis\AllocineSdk\Model\MovieShowtimes;
use Xylis\AllocineSdk\Model\SearchResult;
use Xylis\AllocineSdk\Model\Showtime;
use Xylis\AllocineSdk\Model\Theater;
use Xylis\AllocineSdk\Model\TheaterShowtimes;

final class AllocineClient
{
    private const string BASE_URL = 'https://www.allocine.fr/_/';
    private const string NO_SHOWTIME = 'no.showtime.error';

    private readonly HttpClientInterface $httpClient;
    private float $lastRequestAt = 0.0;

    /** @param float $minInterval minimum number of seconds between two requests */
    public function __construct(
        ?HttpClientInterface $httpClient = null,
        private readonly float $minInterval = 1.0,
    ) {
        $this->httpClient = $httpClient ?? HttpClient::create([
            'timeout' => 10,
            'headers' => ['User-Agent' => 'allocine-php-sdk'],
        ]);
    }

    /**
     * Sponsored results, which AlloCiné adds to every search, are left out.
     *
     * @return list<SearchResult>
     */
    public function search(string $query, ?EntityType $type = null): array
    {
        $payload = $this->get('autocomplete/'.(null === $type ? '' : $type->value.'/').self::encode($query));

        $results = [];
        foreach ($payload['results'] ?? [] as $result) {
            $resultType = EntityType::tryFrom($result['entity_type']);
            if (null !== $resultType && !($result['sponsored'] ?? false)) {
                $results[] = SearchResult::fromApi($resultType, $result);
            }
        }

        return $results;
    }

    /** Finds the city ids and theater ids that the showtimes methods expect. */
    public function searchLocations(string $query): LocationResult
    {
        $values = $this->get('localization_city/'.self::encode($query))['values'] ?? [];

        return new LocationResult(
            array_map(City::fromApi(...), array_column($values['cities'] ?? [], 'node')),
            array_map(Theater::fromApi(...), array_column($values['theaters'] ?? [], 'node')),
        );
    }

    /**
     * Every movie shown in a theater on a given day.
     *
     * @return list<MovieShowtimes>
     */
    public function getTheaterShowtimes(string $theaterId, \DateTimeInterface $day): array
    {
        return array_map(
            static fn (array $result) => new MovieShowtimes(
                Movie::fromApi($result['movie']),
                Showtime::listFromApi($result['showtimes']),
            ),
            $this->getShowtimePages('showtimes/theater-'.self::encode($theaterId), $day),
        );
    }

    /**
     * Every theater showing a movie in or around a city on a given day.
     *
     * @return list<TheaterShowtimes>
     */
    public function getMovieShowtimes(int $movieId, int $cityId, \DateTimeInterface $day): array
    {
        return array_map(
            static fn (array $result) => new TheaterShowtimes(
                Theater::fromApi($result['theater']),
                Showtime::listFromApi($result['showtimes']),
            ),
            $this->getShowtimePages("showtimes/movie-$movieId/near-$cityId", $day),
        );
    }

    /** @return list<array<string, mixed>> */
    private function getShowtimePages(string $path, \DateTimeInterface $day): array
    {
        $results = [];
        $page = 1;
        do {
            $payload = $this->get(\sprintf('%s/d-%s/p-%d/', $path, $day->format('Y-m-d'), $page));

            if ($payload['error'] ?? false) {
                if (self::NO_SHOWTIME === $payload['message']) {
                    break;
                }

                throw new AllocineException(\sprintf('AlloCiné returned the error "%s".', $payload['message']));
            }

            array_push($results, ...$payload['results']);
        } while ($page++ < $payload['pagination']['totalPages']);

        return $results;
    }

    /** @return array<string, mixed> */
    private function get(string $path): array
    {
        $this->throttle();

        try {
            $response = $this->httpClient->request('GET', self::BASE_URL.$path);
            $status = $response->getStatusCode();

            if (200 !== $status) {
                throw new AllocineException(\sprintf('AlloCiné answered HTTP %d for "%s".', $status, $path), $status);
            }

            return $response->toArray();
        } catch (TransportExceptionInterface|DecodingExceptionInterface $e) {
            throw new AllocineException(\sprintf('Unusable AlloCiné response for "%s": %s', $path, $e->getMessage()), 0, $e);
        }
    }

    private function throttle(): void
    {
        $wait = $this->lastRequestAt + $this->minInterval - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }

        $this->lastRequestAt = microtime(true);
    }

    /** AlloCiné's router rejects slashes, even encoded. */
    private static function encode(string $segment): string
    {
        return rawurlencode(str_replace('/', ' ', $segment));
    }
}
