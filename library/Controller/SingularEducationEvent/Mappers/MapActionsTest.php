<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapActionsTest extends TestCase
{
    #[TestDox('reads registration and online links from actions typed by a type property')]
    public function testReadsTypedActions(): void
    {
        $educationEvent = Schema::educationEvent()->potentialAction([
            Schema::action()->type('JoinAction')->url('https://example.com/join'),
            Schema::action()->type('RegisterAction')->url('https://example.com/register')->description('Rektor anmäler.'),
        ]);

        static::assertSame(
            [
                'registrationUrl' => 'https://example.com/register',
                'registrationInfo' => 'Rektor anmäler.',
                'onlineUrl' => 'https://example.com/join',
            ],
            (new MapActions())->map($educationEvent),
        );
    }

    #[TestDox('reads actions of the RegisterAction class and falls back to the offer url')]
    public function testReadsActionClassesAndOfferFallback(): void
    {
        $withClass = Schema::educationEvent()->potentialAction([Schema::registerAction()->url('https://example.com/register')]);
        $withOffer = Schema::educationEvent()->offers([Schema::offer()->url('https://example.com/offer')]);

        static::assertSame('https://example.com/register', (new MapActions())->map($withClass)['registrationUrl']);
        static::assertSame('https://example.com/offer', (new MapActions())->map($withOffer)['registrationUrl']);
    }

    #[TestDox('ignores links that are not urls')]
    public function testIgnoresInvalidUrls(): void
    {
        $educationEvent = Schema::educationEvent()->potentialAction([
            Schema::action()->type('RegisterAction')->url('javascript:alert(1)'),
        ]);

        static::assertNull((new MapActions())->map($educationEvent)['registrationUrl']);
    }
}
