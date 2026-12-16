<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapLabelsTest extends TestCase
{
    #[TestDox('maps keywords from the label term set')]
    public function testMapsLabels(): void
    {
        $educationEvent = Schema::educationEvent()->keywords([
            Schema::definedTerm()->name('Digitalt')->inDefinedTermSet(Schema::definedTermSet()->name('label')),
            Schema::definedTerm()->name('Fysik')->inDefinedTermSet(Schema::definedTermSet()->name('subject')),
            Schema::definedTerm()->name('Begränsat antal platser')->inDefinedTermSet(Schema::definedTermSet()->name('label')),
        ]);

        static::assertSame(['Digitalt', 'Begränsat antal platser'], (new MapLabels())->map($educationEvent));
    }

    #[TestDox('returns an empty list without labels')]
    public function testNoLabels(): void
    {
        static::assertSame([], (new MapLabels())->map(Schema::educationEvent()));
    }
}
