<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class MovieShowtimes
{
    /** @param list<Showtime> $showtimes */
    public function __construct(
        public Movie $movie,
        public array $showtimes,
    ) {
    }
}
