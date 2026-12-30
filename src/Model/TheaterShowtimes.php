<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class TheaterShowtimes
{
    /** @param list<Showtime> $showtimes */
    public function __construct(
        public Theater $theater,
        public array $showtimes,
    ) {
    }
}
