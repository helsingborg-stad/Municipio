<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapOrganizersTest extends TestCase
{
    #[TestDox('maps named organizers with email, telephone and a checked url')]
    public function testMapsOrganizers(): void
    {
        $educationEvent = Schema::educationEvent()->organizer([
            Schema::organization()->name('Pedagogiskt center')->email('pc@example.org')->telephone('042-10 50 00')->url('https://example.org'),
            Schema::organization()->name('Externa')->url('javascript:alert(1)'),
            Schema::organization()->email('no-name@example.org'),
        ]);

        static::assertSame(
            [
                ['name' => 'Pedagogiskt center', 'email' => 'pc@example.org', 'telephone' => '042-10 50 00', 'url' => 'https://example.org'],
                ['name' => 'Externa', 'email' => null, 'telephone' => null, 'url' => null],
            ],
            (new MapOrganizers())->map($educationEvent),
        );
    }
}
