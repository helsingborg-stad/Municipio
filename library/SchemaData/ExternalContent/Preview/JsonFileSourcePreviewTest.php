<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\Schema\Schema;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Rule;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\RuleSet;
use Municipio\SchemaData\ExternalContent\JsonToSchemaObjects\JsonToSchemaObjectsInterface;
use Municipio\SchemaData\ExternalContent\SourceReaders\FileSystem\FileSystem;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class JsonFileSourcePreviewTest extends TestCase
{
    #[TestDox('preview() returns total, matched count and samples of matching objects')]
    public function testPreviewReturnsCountsAndSamples(): void
    {
        $converter = $this->createMock(JsonToSchemaObjectsInterface::class);
        $converter->method('transform')->willReturn([
            Schema::event()->setProperty('@id', '1')->name('Concert'),
            Schema::event()->setProperty('@id', '2')->name('Market'),
        ]);

        $filter = new FilterDefinition([new RuleSet([new Rule('name', 'Market', Operator::EQUALS)], Relation::AND)]);
        $result = (new JsonFileSourcePreview($this->fileSystem(true, '[]'), $converter))->preview($this->config('/tmp/events.json', $filter))->toArray();

        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['matched']);
        $this->assertSame('Market', $result['samples'][0]['name']);
        $this->assertSame('2', $result['samples'][0]['id']);
    }

    #[TestDox('preview() throws when the file does not exist')]
    public function testPreviewThrowsWhenFileIsMissing(): void
    {
        $this->expectException(ExternalContentException::class);
        $this->expectExceptionMessage('Source file not found');

        (new JsonFileSourcePreview($this->fileSystem(false, ''), $this->createMock(JsonToSchemaObjectsInterface::class)))
            ->preview($this->config('/tmp/missing.json', new FilterDefinition([])));
    }

    #[TestDox('preview() refuses files that are not .json files')]
    public function testPreviewRefusesNonJsonFiles(): void
    {
        $this->expectException(ExternalContentException::class);
        $this->expectExceptionMessage('must be a .json file');

        (new JsonFileSourcePreview($this->fileSystem(true, 'x'), $this->createMock(JsonToSchemaObjectsInterface::class)))
            ->preview($this->config('/etc/passwd', new FilterDefinition([])));
    }

    private function fileSystem(bool $exists, string $content): FileSystem
    {
        $fileSystem = $this->createMock(FileSystem::class);
        $fileSystem->method('fileExists')->willReturn($exists);
        $fileSystem->method('fileGetContents')->willReturn($content);
        return $fileSystem;
    }

    private function config(string $path, FilterDefinition $filter): SourceConfigInterface
    {
        $config = $this->createMock(SourceConfigInterface::class);
        $config->method('getSourceJsonFilePath')->willReturn($path);
        $config->method('getFilterDefinition')->willReturn($filter);
        return $config;
    }
}
