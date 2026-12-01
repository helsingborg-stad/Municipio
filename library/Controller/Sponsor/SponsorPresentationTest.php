<?php

declare(strict_types=1);

namespace Municipio\Controller\Sponsor;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class SponsorPresentationTest extends TestCase
{
    private function presentation(): SponsorPresentation
    {
        return new SponsorPresentation(new FakeWpService([
            '__' => static fn(string $text) => $text,
            'escUrlRaw' => static fn(string $url) => $url,
            'wpautop' => static fn(string $text) => $text,
            'wpKsesPost' => static fn(string $text) => $text,
        ]));
    }

    private static function term(string $name, string $group): array
    {
        return ['@type' => 'DefinedTerm', 'name' => $name, 'inDefinedTermSet' => ['@type' => 'DefinedTermSet', 'name' => $group]];
    }

    #[TestDox('map() returns location, activities and preferred contact method for an offer')]
    public function testMapsOfferLocationActivitiesAndContactMethod(): void
    {
        $offer = Schema::sponsorOffer()
            ->setProperty('sponsor:supportLocation', 'Olympiahallen')
            ->setProperty('keywords', [
                self::term('kompetens', 'resource'),
                self::term('cykling', 'activity'),
                self::term('dans', 'activity'),
            ])
            ->setProperty('offeredBy', [
                'name' => 'Företaget',
                'contactPoint' => [
                    'name' => 'Kontakt',
                    'email' => 'kontakt@example.com',
                    'sponsor:preferredContactMethod' => ['telephone', 'email'],
                ],
            ]);

        $result = $this->presentation()->map($offer);

        static::assertSame('Olympiahallen', $result['location']);
        static::assertSame('kompetens', $result['resources']);
        static::assertSame('cykling, dans', $result['activities']);
        static::assertSame('E-mail, Phone', $result['contacts'][0]['preferredContactMethod']);
    }

    #[TestDox('map() reads demand activities from the seeking organization')]
    public function testMapsDemandActivitiesFromOrganization(): void
    {
        $demand = Schema::sponsorDemand()
            ->setProperty('keywords', [self::term('kompetens', 'resource')])
            ->setProperty('@reverse', ['seeks' => [
                'keywords' => [self::term('bollsport', 'activity')],
                'contactPoint' => ['name' => 'Kontakt', 'sponsor:preferredContactMethod' => ['email']],
            ]]);

        $result = $this->presentation()->map($demand);

        static::assertSame('bollsport', $result['activities']);
        static::assertSame('E-mail', $result['contacts'][0]['preferredContactMethod']);
    }

    #[TestDox('map() returns empty values when location, activities and contact method are missing')]
    public function testMapsMissingFieldsToEmptyValues(): void
    {
        $offer = Schema::sponsorOffer()->setProperty('offeredBy', [
            'contactPoint' => ['name' => 'Kontakt', 'sponsor:preferredContactMethod' => ['unknown']],
        ]);

        $result = $this->presentation()->map($offer);

        static::assertSame('', $result['location']);
        static::assertSame('', $result['activities']);
        static::assertSame('', $result['contacts'][0]['preferredContactMethod']);
    }
}
