<?php

namespace Municipio\SchemaData\ExternalContent\JsonToSchemaObjects\SchemaSanitizer;

use DateTimeInterface;
use Municipio\Schema\Schema;
use Municipio\Schema\Thing;
use Municipio\Schema\Type;
use Municipio\SchemaData\SchemaPropertyValueSanitizer\SchemaPropertyValueSanitizer;
use Municipio\SchemaData\Utils\GetSchemaPropertiesWithParamTypes;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\WpTimezone;

class SchemaSanitizerTest extends TestCase
{
    #[TestDox('returns the same schema object that was passed in')]
    public function testReturnsTheSameSchemaObjectThatWasPassedIn(): void
    {
        $schema    = Schema::thing();
        $sanitizer = new SchemaSanitizer(new SchemaPropertyValueSanitizer($this->createTimezoneService()), new GetSchemaPropertiesWithParamTypes());
        $this->assertInstanceOf(Thing::class, $sanitizer->sanitize($schema));
    }

    #[TestDox('converts string date to DateTime object')]
    public function testConvertsStringDateToDateTimeObject(): void
    {
        $schema    = Schema::event()->startDate('2024-01-01T12:00:00Z');
        $sanitizer = new SchemaSanitizer(new SchemaPropertyValueSanitizer($this->createTimezoneService()), new GetSchemaPropertiesWithParamTypes());

        $this->assertInstanceOf(DateTimeInterface::class, $sanitizer->sanitize($schema)->getProperty('startDate'));
        $this->assertEquals('2024-01-01T13:00:00+01:00', $sanitizer->sanitize($schema)->getProperty('startDate')->format(DateTimeInterface::RFC3339));
    }

    /**
     * Creates a site timezone provider for the tests.
     */
    private function createTimezoneService(): WpTimezone
    {
        return new class implements WpTimezone {
            public function wpTimezone(): \DateTimeZone
            {
                return new \DateTimeZone('Europe/Stockholm');
            }
        };
    }
}
