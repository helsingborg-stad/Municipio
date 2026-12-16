<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapPlaceTest extends TestCase
{
    #[TestDox('maps name, address and a directions link')]
    public function testMapsPlace(): void
    {
        $educationEvent = Schema::educationEvent()->location([
            Schema::place()->name('Nicolaiskolans aula')->address('Nicolaigatan 1, Helsingborg'),
        ]);

        $place = (new MapPlace())->map($educationEvent);

        static::assertSame('Nicolaiskolans aula<br>Nicolaigatan 1, Helsingborg', $place['address']);
        static::assertStringStartsWith('https://www.google.com/maps/search/?api=1&query=Nicolaiskolans', $place['url']);
    }

    #[TestDox('has no directions link when the place has no address')]
    public function testNoDirectionsWithoutAddress(): void
    {
        $educationEvent = Schema::educationEvent()->location([Schema::place()->name('På er skola.')]);

        $place = (new MapPlace())->map($educationEvent);

        static::assertSame('På er skola.', $place['address']);
        static::assertNull($place['url']);
    }

    #[TestDox('returns null without a location, e.g. when the organizer comes to the school')]
    public function testNoLocation(): void
    {
        static::assertNull((new MapPlace())->map(Schema::educationEvent()->location([])));
    }
}
