<?php

declare(strict_types=1);

namespace Municipio\SchemaData\Utils;

use Municipio\Schema\Event;
use Municipio\Schema\Thing;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class CachedGetSchemaPropertiesWithParamTypesTest extends TestCase
{
    #[TestDox('returns the inner result and asks the inner service only once per schema type')]
    public function testReturnsInnerResultAndAsksInnerOncePerSchemaType(): void
    {
        $properties = ['name' => ['string']];
        $inner      = $this->createMock(GetSchemaPropertiesWithParamTypesInterface::class);
        $inner->expects(static::once())
            ->method('getSchemaPropertiesWithParamTypes')
            ->with(Thing::class)
            ->willReturn($properties);

        $sut = new CachedGetSchemaPropertiesWithParamTypes($inner);

        static::assertSame($properties, $sut->getSchemaPropertiesWithParamTypes(Thing::class));
        static::assertSame($properties, $sut->getSchemaPropertiesWithParamTypes(Thing::class));
    }

    #[TestDox('asks the inner service separately for each schema type')]
    public function testAsksInnerSeparatelyForEachSchemaType(): void
    {
        $inner = $this->createMock(GetSchemaPropertiesWithParamTypesInterface::class);
        $inner->expects(static::exactly(2))
            ->method('getSchemaPropertiesWithParamTypes')
            ->willReturnCallback(static fn(string $schemaType): array => [$schemaType => ['string']]);

        $sut = new CachedGetSchemaPropertiesWithParamTypes($inner);

        static::assertSame([Thing::class => ['string']], $sut->getSchemaPropertiesWithParamTypes(Thing::class));
        static::assertSame([Event::class => ['string']], $sut->getSchemaPropertiesWithParamTypes(Event::class));
    }
}
