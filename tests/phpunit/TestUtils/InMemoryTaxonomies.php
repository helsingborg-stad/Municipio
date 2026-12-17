<?php

declare(strict_types=1);

namespace Municipio\TestUtils;

use AcfService\Implementations\FakeAcfService;
use Municipio\Content\Taxonomy\TaxonomyDefinitions;
use WpService\Implementations\FakeWpService;

/**
 * A list of taxonomies in memory, for tests.
 */
final class InMemoryTaxonomies
{
    public TaxonomyDefinitions $definitions;

    private function __construct(public array $rows)
    {
        $this->definitions = new TaxonomyDefinitions(
            new FakeWpService([
                'sanitizeTitle' => static fn (string $title): string => str_replace(' ', '-', strtolower(trim($title))),
                'sanitizeTextField' => static fn (string $text): string => trim($text),
                'wpSlash'       => static fn ($value) => $value,
            ]),
            new FakeAcfService([
                'getField'    => fn () => $this->rows,
                'updateField' => function ($selector, $value): bool {
                    $this->rows = $value;
                    return true;
                },
            ])
        );
    }

    public static function create(array $rows): self
    {
        return new self($rows);
    }
}
