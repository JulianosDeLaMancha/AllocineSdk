<?php

declare(strict_types=1);

namespace Xylis\AllocineSdk\Model;

enum EntityType: string
{
    case Movie = 'movie';
    case Series = 'series';
    case Theater = 'theater';
    case Person = 'person';
}
