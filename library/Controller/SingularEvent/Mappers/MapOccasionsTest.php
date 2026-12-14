<?php

namespace Municipio\Controller\SingularEvent\Mappers;

use Municipio\Controller\SingularEvent;
use Municipio\Controller\SingularEvent\Mappers\Occasion\OccasionInterface;
use Municipio\Schema\Schema;
use Municipio\SchemaData\SchemaPropertyValueSanitizer\DateTimeSanitizer;
use Municipio\SchemaData\SchemaPropertyValueSanitizer\NullSanitizer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class MapOccasionsTest extends TestCase
{
    #[TestDox('returns an array of Occasion objects')]
    public function testReturnsArrayOfOccasionObjects()
    {
        $event = Schema::event()->eventSchedule([
            Schema::schedule()->startDate(new \DateTime('2025-12-24 18:00'))->endDate(new \DateTime('2025-12-24 20:00')),
        ]);

        $mapper    = new MapOccasions('', null);
        $occasions = $mapper->map($event);

        $this->assertIsArray($occasions);
        $this->assertCount(1, $occasions);
        $this->assertInstanceOf(OccasionInterface::class, $occasions[0]);
    }

    #[TestDox('appends indicator to occasion url')]
    public function testAppendsIndicatorToOccasionUrl()
    {
        $event = Schema::event()->eventSchedule([
        Schema::schedule()->startDate(new \DateTime('2025-12-24 18:00'))->endDate(new \DateTime('2025-12-24 20:00')),
        ]);

        $mapper    = new MapOccasions('https://example.com/event', null);
        $occasions = $mapper->map($event);
        $url       = $occasions[0]->getUrl();

        $this->assertStringStartsWith('https://example.com/event', $url);
        // Ensure the URL contains the GET param for current occasion
        $this->assertStringContainsString('?' . SingularEvent::CURRENT_OCCASION_GET_PARAM, $url);
        // Ensure the date value is present
        $this->assertNotEmpty(explode('=', $url)[1]);
    }

    #[TestDox('marks the correct occasion as current based on provided DateTime')]
    public function testMarksCorrectOccasionAsCurrent()
    {
        $event = Schema::event()->eventSchedule([
            Schema::schedule()->startDate(new \DateTime('2025-12-24 18:00'))->endDate(new \DateTime('2025-12-24 20:00')),
            Schema::schedule()->startDate(new \DateTime('2025-12-25 18:00'))->endDate(new \DateTime('2025-12-25 20:00')),
        ]);

        $currentlyViewing = new \DateTime('2025-12-25 18:00');
        $mapper           = new MapOccasions('https://example.com/event', $currentlyViewing);
        $occasions        = $mapper->map($event);

        $this->assertFalse($occasions[0]->isCurrent());
        $this->assertTrue($occasions[1]->isCurrent());
    }

    /**
     * Verifies that a local occasion link selects and exports the original UTC instant.
     */
    public function testLocalOccasionLinkSelectsAndExportsUtcSchedule(): void
    {
        $wpService = new class extends FakeWpService {
            public function wpTimezone(): \DateTimeZone
            {
                return new \DateTimeZone('Europe/Stockholm');
            }
        };
        $sanitizer = new DateTimeSanitizer(new NullSanitizer(), $wpService);
        $start = $sanitizer->sanitize('2027-02-27T18:30:00Z', ['\DateTimeInterface']);
        $end = $sanitizer->sanitize('2027-02-27T19:30:00Z', ['\DateTimeInterface']);
        $event = Schema::event()->name('Event')->eventSchedule([
            Schema::schedule()->startDate($start)->endDate($end),
        ]);
        $occasion = (new MapOccasions('https://example.com/event'))->map($event)[0];
        $controller = new class($wpService) extends SingularEvent {
            public function __construct(FakeWpService $wpService)
            {
                $this->wpService = $wpService;
            }
        };
        $previousGet = $_GET;

        try {
            parse_str(parse_url($occasion->getUrl(), PHP_URL_QUERY), $_GET);
            $method = new \ReflectionMethod(SingularEvent::class, 'tryGetCurrentDateFromGetParam');
            $selected = $method->invoke($controller);
            $selectedOccasion = (new MapOccasions('https://example.com/event', $selected))->map($event)[0];
            $calendar = (new MapIcsUrlFromOccasion($selectedOccasion, $wpService))->map($event);
        } finally {
            $_GET = $previousGet;
        }

        $this->assertSame('2027-02-27 19:30', $occasion->getStartDate());
        $this->assertTrue($selectedOccasion->isCurrent());
        $this->assertStringContainsString('DTSTART:20270227T183000Z', $calendar);
        $this->assertStringContainsString('DTEND:20270227T193000Z', $calendar);
    }
}
