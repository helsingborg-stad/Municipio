<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class SourceSummaryTest extends TestCase
{
    #[TestDox('describe() summarises a Typesense source without rules')]
    public function testDescribesTypesenseSource(): void
    {
        $summary = $this->summary()->describe([
            'post_type'                   => 'event',
            'source_type'                 => 'typesense',
            'source_typesense_host'       => 'example.com',
            'source_typesense_collection' => 'Event',
            'automatic_import_schedule'   => 'hourly',
            'rules'                       => [],
        ]);

        static::assertSame('event · typesense · example.com › Event · Once Hourly · No filter rules', $summary);
    }

    #[TestDox('describe() shows the file path of a JSON source and Never for an unknown schedule')]
    public function testDescribesJsonSource(): void
    {
        $summary = $this->summary()->describe([
            'post_type'                 => 'place',
            'source_type'               => 'json',
            'source_json_file_path'     => '/data/places.json',
            'automatic_import_schedule' => '0',
        ]);

        static::assertSame('place · json · /data/places.json · Never · No filter rules', $summary);
    }

    #[TestDox('describe() describes a single rule with the operator label')]
    public function testDescribesSingleRule(): void
    {
        $summary = $this->summary()->describe([
            'post_type'   => 'event',
            'source_type' => 'typesense',
            'rules'       => [['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'x']],
        ]);

        static::assertStringEndsWith('name does not contain words “x”', $summary);
    }

    #[TestDox('describe() joins several rules with the relation')]
    public function testDescribesRelation(): void
    {
        $rules = [
            ['property_path' => 'a', 'operator' => 'EQUALS', 'value' => '1'],
            ['property_path' => 'b', 'operator' => 'EQUALS', 'value' => '2'],
        ];

        static::assertStringEndsWith('All of: a is equal to “1”; b is equal to “2”', $this->summary()->describe(['rules' => $rules, 'rules_relation' => 'AND']));
        static::assertStringEndsWith('Any of: a is equal to “1”; b is equal to “2”', $this->summary()->describe(['rules' => $rules, 'rules_relation' => 'OR']));
    }

    private function summary(): SourceSummary
    {
        return new SourceSummary(
            ['hourly' => 'Once Hourly'],
            ['EQUALS' => 'is equal to', 'NOT_CONTAINS' => 'does not contain words'],
            new FakeWpService(['__' => static fn(string $text): string => $text]),
        );
    }
}
