<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

final readonly class LocationResult
{
    /**
     * @param list<City>    $cities
     * @param list<Theater> $theaters
     */
    public function __construct(
        public array $cities,
        public array $theaters,
    ) {
    }
}
