<?php

declare(strict_types=1);

namespace Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class TaxonomyWithNameTest extends TestCase
{
    #[TestDox('uses the given name and delegates everything else to the inner taxonomy')]
    public function testUsesGivenName(): void
    {
        $inner = new Taxonomy('EducationEvent', 'audience.audienceType', ['post'], 'Target groups', 'Target group');
        $taxonomy = new TaxonomyWithName($inner, 'education_target_group');

        static::assertSame('education_target_group', $taxonomy->getName());
        static::assertSame('audience.audienceType', $taxonomy->getSchemaProperty());
        static::assertSame($inner->getArguments(), $taxonomy->getArguments());
    }
}
