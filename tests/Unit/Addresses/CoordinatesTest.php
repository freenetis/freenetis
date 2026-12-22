<?php

declare(strict_types=1);

namespace Tests\Unit\Addresses;

use App\Domain\Addresses\Coordinates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CoordinatesTest extends TestCase
{
    #[DataProvider('texts')]
    public function test_it_reads_a_place_as_people_write_it(string $text, ?string $read): void
    {
        $this->assertSame($read, Coordinates::parse($text)?->toText());
    }

    /** @return array<string, array{string, string|null}> */
    public static function texts(): array
    {
        return [
            'decimal degrees' => ['49.0880, 17.8735', '49.088, 17.8735'],
            'a space alone' => ['49.0880 17.8735', '49.088, 17.8735'],
            'sides said' => ['49.0880N, 17.8735E', '49.088, 17.8735'],
            'south and west' => ['33.5 S, 70.25 W', '-33.5, -70.25'],
            'below zero' => ['-33.5, -70.25', '-33.5, -70.25'],
            'degrees, minutes and seconds' => ['49°5′16.8″N, 17°52′24.6″E', '49.088, 17.8735'],
            'the same on a common keyboard' => ['49° 5\' 16.8" N, 17° 52\' 24.6" E', '49.088, 17.8735'],
            'decimal commas' => ['49,0880, 17,8735', '49.088, 17.8735'],
            'decimal commas and a space' => ['49,0880 17,8735', '49.088, 17.8735'],
            'whole degrees' => ['49, 17', '49, 17'],
            'commas that could mean two places' => ['49,17,8', null],
            'the sides first' => ['N 49.0880, E 17.8735', '49.088, 17.8735'],
            'the sides first in degrees' => ['N 49°5′16.8″, E 17°52′24.6″', '49.088, 17.8735'],
            'a latitude past the pole' => ['91, 17', null],
            'a longitude past the line' => ['49, 181', null],
            'one number' => ['49.0880', null],
            'a word' => ['Slavičín', null],
            'nothing' => ['', null],
        ];
    }

    public function test_postgis_gets_the_longitude_first(): void
    {
        $this->assertSame('SRID=4326;POINT(17.8735 49.088)', new Coordinates(49.088, 17.8735)->toEwkt());
    }

    public function test_places_within_the_rounding_of_the_old_version_are_one(): void
    {
        $place = new Coordinates(49.088, 17.8735);

        $this->assertTrue($place->isNear(new Coordinates(49.0880019, 17.8735009)));
        $this->assertFalse($place->isNear(new Coordinates(49.0880021, 17.8735)));
        $this->assertFalse($place->isNear(new Coordinates(49.088, 17.8735011)));
    }
}
