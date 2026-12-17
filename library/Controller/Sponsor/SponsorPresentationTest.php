<?php

declare(strict_types=1);

namespace Municipio\Controller\Sponsor;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class SponsorPresentationTest extends TestCase
{
    private function presentation(): SponsorPresentation
    {
        return new SponsorPresentation(new FakeWpService([
            'escUrlRaw' => static fn(string $url) => $url,
            'wpautop' => static fn(string $text) => $text,
            'wpKsesPost' => static fn(string $text) => $text,
        ]));
    }

    private static function term(string $name, string $group): array
    {
        return ['@type' => 'DefinedTerm', 'name' => $name, 'inDefinedTermSet' => ['@type' => 'DefinedTermSet', 'name' => $group]];
    }

    private static function offerWithContact(array $contactPoint): \Municipio\Schema\SponsorOffer
    {
        return Schema::sponsorOffer()->setProperty('offeredBy', ['contactPoint' => [
            'name' => 'Kontakt',
            'email' => 'kontakt@example.com',
            'telephone' => '+46 70 000 00 00',
            ...$contactPoint,
        ]]);
    }

    #[TestDox('map() returns location and activities for an offer')]
    public function testMapsOfferLocationAndActivities(): void
    {
        $offer = Schema::sponsorOffer()
            ->setProperty('sponsor:supportLocation', 'Olympiahallen')
            ->setProperty('keywords', [
                self::term('kompetens', 'resource'),
                self::term('cykling', 'activity'),
                self::term('dans', 'activity'),
            ]);

        $result = $this->presentation()->map($offer);

        static::assertSame('Olympiahallen', $result['location']);
        static::assertSame('kompetens', $result['resources']);
        static::assertSame('cykling, dans', $result['activities']);
    }

    #[TestDox('map() reads demand activities from the seeking organization')]
    public function testMapsDemandActivitiesFromOrganization(): void
    {
        $demand = Schema::sponsorDemand()
            ->setProperty('keywords', [self::term('kompetens', 'resource')])
            ->setProperty('@reverse', ['seeks' => [
                'keywords' => [self::term('bollsport', 'activity')],
                'contactPoint' => ['name' => 'Kontakt', 'email' => 'kontakt@example.com', 'sponsor:preferredContactMethod' => ['email']],
            ]]);

        $result = $this->presentation()->map($demand);

        static::assertSame('bollsport', $result['activities']);
        static::assertSame('kontakt@example.com', $result['contacts'][0]['email']);
    }

    #[TestDox('map() shows only the preferred contact channels: $_dataName')]
    #[DataProvider('preferredContactProvider')]
    public function testShowsOnlyPreferredContactChannels(array $contactPoint, string $expectedEmail, string $expectedTelephone): void
    {
        $contact = $this->presentation()->map(self::offerWithContact($contactPoint))['contacts'][0];

        static::assertSame($expectedEmail, $contact['email']);
        static::assertSame($expectedTelephone, $contact['telephone']);
        static::assertSame($expectedTelephone === '' ? '' : '+46700000000', $contact['telephoneHref']);
    }

    public static function preferredContactProvider(): array
    {
        return [
            'email only' => [['sponsor:preferredContactMethod' => ['email']], 'kontakt@example.com', ''],
            'telephone only' => [['sponsor:preferredContactMethod' => ['telephone']], '', '+46 70 000 00 00'],
            'both' => [['sponsor:preferredContactMethod' => ['email', 'telephone']], 'kontakt@example.com', '+46 70 000 00 00'],
            'no preference' => [[], 'kontakt@example.com', '+46 70 000 00 00'],
            'unknown preference' => [['sponsor:preferredContactMethod' => ['fax']], 'kontakt@example.com', '+46 70 000 00 00'],
            'preferred channel is empty' => [['telephone' => '', 'sponsor:preferredContactMethod' => ['telephone']], 'kontakt@example.com', ''],
        ];
    }

    #[TestDox('map() returns empty values when location and activities are missing')]
    public function testMapsMissingFieldsToEmptyValues(): void
    {
        $result = $this->presentation()->map(Schema::sponsorOffer());

        static::assertSame('', $result['location']);
        static::assertSame('', $result['activities']);
        static::assertSame([], $result['contacts']);
    }
}
