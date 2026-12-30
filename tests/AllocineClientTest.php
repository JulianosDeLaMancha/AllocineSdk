<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Xylis\AllocineSdk\AllocineClient;
use Xylis\AllocineSdk\Exception\AllocineException;
use Xylis\AllocineSdk\Model\EntityType;

final class AllocineClientTest extends TestCase
{
    /** @var list<string> */
    private array $urls = [];

    public function testSearchSkipsSponsoredAndUnknownResults(): void
    {
        $client = $this->client(new JsonMockResponse(['results' => [
            ['entity_type' => 'movie', 'entity_id' => '1', 'label' => 'Ad', 'sponsored' => true, 'data' => []],
            ['entity_type' => 'news', 'entity_id' => '2', 'label' => 'News', 'data' => []],
            ['entity_type' => 'movie', 'entity_id' => '3', 'label' => 'Film', 'original_label' => 'Movie', 'data' => ['year' => '2020']],
        ]]));

        $results = $client->search('un film/été');

        self::assertCount(1, $results);
        self::assertSame(EntityType::Movie, $results[0]->type);
        self::assertSame('3', $results[0]->id);
        self::assertSame('Movie', $results[0]->originalLabel);
        self::assertNull($results[0]->thumbnailUrl);
        self::assertSame(['https://www.allocine.fr/_/autocomplete/un%20film%20%C3%A9t%C3%A9'], $this->urls);
    }

    public function testSearchByType(): void
    {
        self::assertSame([], $this->client(new JsonMockResponse(['results' => []]))->search('x', EntityType::Theater));
        self::assertSame(['https://www.allocine.fr/_/autocomplete/theater/x'], $this->urls);
    }

    public function testSearchLocations(): void
    {
        $locations = $this->client(new JsonMockResponse(['values' => [
            'cities' => [['node' => ['id' => 10, 'name' => 'Ville', 'zip' => '01000']]],
            'theaters' => [['node' => ['internalId' => 'P1', 'name' => 'Ciné ', 'location' => ['zip' => '01000', 'city' => 'Ville']]]],
        ]]))->searchLocations('ville');

        self::assertSame(10, $locations->cities[0]->id);
        self::assertSame('P1', $locations->theaters[0]->id);
        self::assertSame('Ciné', $locations->theaters[0]->name);
        self::assertNull($locations->theaters[0]->address);
    }

    public function testTheaterShowtimesFollowsPagesAndSortsShowtimes(): void
    {
        $client = $this->client(
            self::page(1, 2, ['movie' => self::movie(1, '1h 43min'), 'showtimes' => [
                'original' => [self::showtime(11, '2026-12-30T20:00:00')],
                'multiple' => [self::showtime(12, '2026-12-30T14:00:00')],
            ]]),
            self::page(2, 2, ['movie' => self::movie(2, null), 'showtimes' => ['original' => []]]),
        );

        $program = $client->getTheaterShowtimes('P1', new \DateTimeImmutable('2026-12-30'));

        self::assertSame([1, 2], array_map(static fn ($entry) => $entry->movie->id, $program));
        self::assertSame(103, $program[0]->movie->runtimeMinutes);
        self::assertSame(['Ada Martin'], $program[0]->movie->directors);
        self::assertSame(['Comédie'], $program[0]->movie->genres);
        self::assertNull($program[1]->movie->runtimeMinutes);
        self::assertSame([12, 11], array_map(static fn ($showtime) => $showtime->id, $program[0]->showtimes));
        self::assertSame('2026-12-30T14:00:00+01:00', $program[0]->showtimes[0]->startsAt->format(\DATE_ATOM));
        self::assertSame('https://cinema.example/book', $program[0]->showtimes[0]->bookingUrl);
        self::assertSame([
            'https://www.allocine.fr/_/showtimes/theater-P1/d-2026-12-30/p-1/',
            'https://www.allocine.fr/_/showtimes/theater-P1/d-2026-12-30/p-2/',
        ], $this->urls);
    }

    public function testMovieShowtimes(): void
    {
        $theaters = $this->client(self::page(1, 1, [
            'theater' => ['internalId' => 'P1', 'name' => 'Ciné', 'location' => ['city' => 'Ville', 'zip' => '01000', 'address' => '1 rue A']],
            'showtimes' => ['original' => [self::showtime(11, '2026-12-30T20:00:00')]],
        ]))->getMovieShowtimes(5, 10, new \DateTimeImmutable('2026-12-30'));

        self::assertSame('1 rue A', $theaters[0]->theater->address);
        self::assertCount(1, $theaters[0]->showtimes);
        self::assertSame(['https://www.allocine.fr/_/showtimes/movie-5/near-10/d-2026-12-30/p-1/'], $this->urls);
    }

    public function testDayWithoutShowtimeIsEmpty(): void
    {
        $client = $this->client(new JsonMockResponse(['error' => true, 'message' => 'no.showtime.error', 'results' => []]));

        self::assertSame([], $client->getTheaterShowtimes('P1', new \DateTimeImmutable()));
    }

    public function testOtherApiErrorThrows(): void
    {
        $client = $this->client(new JsonMockResponse(['error' => true, 'message' => 'boom', 'results' => []]));

        $this->expectExceptionObject(new AllocineException('AlloCiné returned the error "boom".'));
        $client->getTheaterShowtimes('P1', new \DateTimeImmutable());
    }

    public function testHttpErrorKeepsStatus(): void
    {
        $this->expectException(AllocineException::class);
        $this->expectExceptionCode(404);
        $this->client(new MockResponse('<html>', ['http_code' => 404]))->getTheaterShowtimes('ZZ', new \DateTimeImmutable());
    }

    public function testHtmlResponseThrows(): void
    {
        $this->expectException(AllocineException::class);
        $this->expectExceptionCode(0);
        $this->client(new MockResponse('<html>'))->search('x');
    }

    public function testRequestsAreSpaced(): void
    {
        $client = new AllocineClient(new MockHttpClient(static fn () => new JsonMockResponse(['results' => []])), 0.2);

        $start = microtime(true);
        $client->search('a');
        $client->search('b');

        self::assertGreaterThanOrEqual(0.19, microtime(true) - $start);
    }

    private function client(MockResponse ...$responses): AllocineClient
    {
        return new AllocineClient(new MockHttpClient(function (string $method, string $url) use (&$responses): MockResponse {
            $this->urls[] = $url;

            return array_shift($responses) ?? throw new \LogicException("Unexpected request to $url");
        }), 0.0);
    }

    /** @param array<string, mixed> $result */
    private static function page(int $page, int $totalPages, array $result): JsonMockResponse
    {
        return new JsonMockResponse([
            'error' => false,
            'message' => null,
            'results' => [$result],
            'pagination' => ['page' => $page, 'totalPages' => $totalPages],
        ]);
    }

    /** @return array<string, mixed> */
    private static function movie(int $id, ?string $runtime): array
    {
        return [
            'internalId' => $id,
            'title' => "Film $id",
            'runtime' => $runtime,
            'genres' => [['id' => 1, 'translate' => 'Comédie']],
            'credits' => [['person' => ['firstName' => 'Ada', 'lastName' => 'Martin'], 'position' => ['name' => 'DIRECTOR']]],
        ];
    }

    /** @return array<string, mixed> */
    private static function showtime(int $id, string $startsAt): array
    {
        return [
            'internalId' => $id,
            'startsAt' => $startsAt,
            'diffusionVersion' => 'ORIGINAL',
            'projection' => null,
            'tags' => [],
            'data' => ['ticketing' => [
                ['urls' => ['https://relay.example/book'], 'provider' => 'relay'],
                ['urls' => ['https://cinema.example/book'], 'provider' => 'default'],
            ]],
        ];
    }
}
