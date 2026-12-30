# AlloCiné SDK

Unofficial PHP SDK for the internal JSON endpoints of `www.allocine.fr`: search, theaters and showtimes.

## Before you use it

AlloCiné has no public API and has not endorsed this SDK.
[Article 7.5 of its terms of use](https://www.allocine.fr/service/conditions.html) forbids extracting or reusing the site's data without written permission,
and its `robots.txt` disallows `/_/`, the path this SDK calls.
The SDK is meant for low-volume personal use: for anything else, ask AlloCiné for permission.
The MIT license covers this code, not AlloCiné's data.

The client waits at least one second between two requests and does not work around any blocking.
The endpoints are undocumented and may change without notice.

## Installation

Requires PHP 8.4 or later.

```bash
composer require xylis/allocine-sdk
```

## Usage

```php
use Xylis\AllocineSdk\AllocineClient;
use Xylis\AllocineSdk\Model\EntityType;

$allocine = new AllocineClient();

// Movies, series, theaters and people
$movies = $allocine->search('dune', EntityType::Movie);

// City and theater ids
$locations = $allocine->searchLocations('Lyon');

// Everything shown in a theater
foreach ($allocine->getTheaterShowtimes('P0005', new DateTimeImmutable('today')) as $entry) {
    echo $entry->movie->title, PHP_EOL;
    foreach ($entry->showtimes as $showtime) {
        echo '  ', $showtime->startsAt->format('H:i'), ' ', $showtime->version, PHP_EOL;
    }
}

// Theaters showing a movie around a city
$theaters = $allocine->getMovieShowtimes((int) $movies[0]->id, $locations->cities[0]->id, new DateTimeImmutable('today'));
```

A day without showtimes returns an empty list.
Nullable properties can really be null: AlloCiné sometimes omits a rating that it returns on the next call.
Showtimes carry no UTC offset, so the SDK assumes Europe/Paris, which is wrong for overseas theaters.
An HTTP, network or format error throws an `AllocineException`, whose code is the HTTP status (0 without a usable response).

## Development

```bash
composer test
composer stan
```

## License

[MIT](LICENSE)
