<?php

namespace Municipio\SchemaData\SchemaPropertyValueSanitizer;

use PHPUnit\Framework\TestCase;
use WpService\Contracts\WpTimezone;

class DateTimeSanitizerTest extends TestCase
{
    public function testReturnsDateAsString()
    {
        $sanitizer = $this->createSanitizer();
        $sanitized = $sanitizer->sanitize('2021-01-01', ['string']);
        $this->assertEquals('2021-01-01', $sanitized);
    }

    public function testReturnsDateTimeAsDateTime()
    {
        $sanitizer = $this->createSanitizer();
        $dateTime  = $sanitizer->sanitize('2021-01-01 12:00', ['\DateTimeInterface']);
        $this->assertInstanceOf(\DateTime::class, $dateTime);
    }

    public function testReturnsArrayOfDates()
    {
        $sanitizer = $this->createSanitizer();
        $sanitized = $sanitizer->sanitize(['2021-01-01'], ['\DateTimeInterface[]']);

        $this->assertEquals('2021-01-01', $sanitized[0]->format('Y-m-d'));
    }

    /**
     * Verifies conversion of explicit offsets, daylight saving time, and local dates.
     */
    public function testConvertsDatesToSiteTimezoneWithoutChangingTheirInstant(): void
    {
        $sanitizer = $this->createSanitizer();
        $dates = [
            '2027-02-27T18:30:00.000Z',
            '2027-07-27T18:30:00+02:00',
            '2027-07-27T18:30:00Z',
            '2027-02-27 18:30:00',
            '2027-02-27T23:30:00Z',
        ];

        $result = $sanitizer->sanitize($dates, ['\DateTimeInterface[]']);

        $this->assertSame(
            ['2027-02-27 19:30 +01:00', '2027-07-27 18:30 +02:00', '2027-07-27 20:30 +02:00', '2027-02-27 18:30 +01:00', '2027-02-28 00:30 +01:00'],
            array_map(fn ($date) => $date->format('Y-m-d H:i P'), $result),
        );
        $this->assertSame((new \DateTimeImmutable($dates[0]))->getTimestamp(), $result[0]->getTimestamp());
    }

    /**
     * Verifies that existing date objects are converted without mutating them.
     */
    public function testConvertsDateObjectsWithoutMutatingTheOriginal(): void
    {
        $sanitizer = $this->createSanitizer();
        $original = new \DateTime('2027-02-27T18:30:00Z');

        $result = $sanitizer->sanitize($original, ['\DateTimeInterface']);

        $this->assertSame('19:30 +01:00', $result->format('H:i P'));
        $this->assertSame('18:30 +00:00', $original->format('H:i P'));
        $this->assertSame($original->getTimestamp(), $result->getTimestamp());
    }

    /**
     * Verifies invalid strings are left unchanged.
     */
    public function testLeavesInvalidDateUnchanged(): void
    {
        $sanitizer = $this->createSanitizer();

        $result = $sanitizer->sanitize('not a date', ['\DateTimeInterface']);

        $this->assertSame('not a date', $result);
    }

    /**
     * Creates a sanitizer using the Stockholm site timezone.
     */
    private function createSanitizer(): DateTimeSanitizer
    {
        $wpService = new class implements WpTimezone {
            public function wpTimezone(): \DateTimeZone
            {
                return new \DateTimeZone('Europe/Stockholm');
            }
        };

        return new DateTimeSanitizer(new NullSanitizer(), $wpService);
    }
}
