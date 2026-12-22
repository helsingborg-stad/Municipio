<?php

namespace ComponentLibrary\Component\Fileinput;

use ComponentLibrary\Cache\CacheInterface;
use ComponentLibrary\ComponentConfiguration\ComponentDataReflector;
use PHPUnit\Framework\TestCase;

class FileinputTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestDox('can be instantiated')]
    public function testCanBeInstantiated()
    {
        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        $fileinput = new Fileinput(static::getData(), $cache, $tagSanitizer);
        $this->assertInstanceOf(Fileinput::class, $fileinput);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('sets max number of files if provided')]
    public function testSetsMaxNumberOfFilesIfProvided()
    {
        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        $fileinput = new Fileinput(static::getData(['filesMax' => 3]), $cache, $tagSanitizer);

        $resultData = $fileinput->getData();

        static::assertSame(3, $resultData['attributeList']['data-js-file-max']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('sets min number of files if provided')]
    public function testSetsMinNumberOfFilesIfProvided()
    {
        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        $fileinput = new Fileinput(static::getData(['filesMin' => 3, 'filesMax' => 5]), $cache, $tagSanitizer);

        $resultData = $fileinput->getData();

        static::assertSame(3, $resultData['attributeList']['data-js-file-min']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('Throws error if min number of files is negative')]
    public function testThrowsErrorIfMinNumberOfFilesIsNegative()
    {
        static::expectException(\TypeError::class);

        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        new Fileinput(static::getData(['filesMin' => -1]), $cache, $tagSanitizer);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('Throws error if min number of files greater than max number of files')]
    public function testThrowsErrorIfMinNumberOfFilesGreaterThanMaxNumberOfFiles()
    {
        static::expectException(\TypeError::class);

        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        new Fileinput(static::getData(['filesMin' => 5, 'filesMax' => 3]), $cache, $tagSanitizer);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('Throws error if min number is not an integer')]
    public function testThrowsErrorIfMinNumberIsNotAnInteger()
    {
        static::expectException(\TypeError::class);

        $cache = static::createCache();
        $tagSanitizer = static::createTagSanitizer();
        new Fileinput(static::getData(['filesMin' => 'string']), $cache, $tagSanitizer);
    }

    private static function getData(array $merge = []): array
    {
        $defaultData = (new ComponentDataReflector())->getDefaultArguments(FileinputData::class);

        return array_merge($defaultData, $merge);
    }

    private static function createCache(): CacheInterface
    {
        return new class implements CacheInterface {
            public function get(string $key, ?string $group = null): mixed
            {
                return null;
            }

            public function set(string $key, mixed $data, ?string $group = null): void {}
        };
    }

    private static function createTagSanitizer(): \ComponentLibrary\Helper\TagSanitizerInterface
    {
        return new class implements \ComponentLibrary\Helper\TagSanitizerInterface {
            public function removeATags(string $string): string
            {
                return strip_tags($string, '<a>');
            }
        };
    }
}
