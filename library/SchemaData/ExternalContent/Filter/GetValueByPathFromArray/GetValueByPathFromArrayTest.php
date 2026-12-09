<?php

namespace Municipio\SchemaData\ExternalContent\Filter\GetValueByPathFromArray;

use PHPUnit\Framework\TestCase;

class GetValueByPathFromArrayTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testCanBeInstantiated()
    {
        $getValueByPath = new GetValueByPathFromArray();
        $this->assertInstanceOf(GetValueByPathFromArray::class, $getValueByPath);
    }

    #[TestDox('returns value from array by path')]
    public function testGetValueByPathReturnsValueFromArrayByPath()
    {
        $array = [ 'foo' => [ 'bar' => 'baz' ] ];

        $getValueByPath = new GetValueByPathFromArray();
        $this->assertEquals('baz', $getValueByPath->getValueByPath($array, 'foo.bar'));
    }

    #[TestDox('returns value from object by path when object is transformed to array')]
    public function testGetValueByPathReturnsValueFromObjectByPath()
    {
        $object = (object) [ 'foo' => (object) [ 'bar' => 'baz' ] ];
        $array  = json_decode(json_encode($object), true);

        $getValueByPath = new GetValueByPathFromArray();
        $this->assertEquals('baz', $getValueByPath->getValueByPath($array, 'foo.bar'));
    }

    #[TestDox('if the nested value is an array, return an array containing all the values')]
    public function testIfTheNestedValueIsAnArrayReturnAnArrayContainingAllTheValues()
    {
        $array = [
            'foo' => [
                ['bar' => 'baz'],
                ['bar' => 'qux']
            ]
        ];

        $getValueByPath = new GetValueByPathFromArray();

        $this->assertEquals(['baz', 'qux'], $getValueByPath->getValueByPath($array, 'foo.bar'));
    }

    public function testMissingOrNonArrayPathSegmentsReturnNull(): void
    {
        $getValueByPath = new GetValueByPathFromArray();

        $this->assertNull($getValueByPath->getValueByPath([], 'foo.bar'));
        $this->assertNull($getValueByPath->getValueByPath(['foo' => 'value'], 'foo.bar'));
        $this->assertSame([], $getValueByPath->getValueByPath(['foo' => []], 'foo.bar'));
        $this->assertSame([null, 'baz'], $getValueByPath->getValueByPath(
            ['foo' => [[], ['bar' => 'baz']]],
            'foo.bar'
        ));
    }
}
