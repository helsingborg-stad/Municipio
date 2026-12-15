<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\_x;

class MapFactsTest extends TestCase
{
    #[TestDox('groups keywords by their term set, in the facts order, with the audience note last')]
    public function testGroupsKeywordsBySet(): void
    {
        $term = static fn(string $name, string $set) => Schema::definedTerm()->name($name)->inDefinedTermSet(Schema::definedTermSet()->name($set));

        $educationEvent = Schema::educationEvent()
            ->keywords([
                $term('Utan elever', 'participants'),
                $term('Mellanstadiet (4–6)', 'school-form'),
                $term('Högstadiet (7–9)', 'school-form'),
                $term('Skolledare', 'staff-role'),
                $term('Kommande datum', 'offering-type'),
                $term('Trygghet, hälsa och studiero', 'subject'),
            ])
            ->audience([Schema::educationalAudience()->audienceType('Skolpersonal årskurs 6–9')]);

        static::assertSame(
            [
                ['label' => 'Target groups', 'value' => 'Mellanstadiet (4–6), Högstadiet (7–9)'],
                ['label' => 'Subjects and areas', 'value' => 'Trygghet, hälsa och studiero'],
                ['label' => 'Staff roles', 'value' => 'Skolledare'],
                ['label' => 'Participants', 'value' => 'Utan elever'],
                ['label' => 'Target group, comment', 'value' => 'Skolpersonal årskurs 6–9'],
            ],
            (new MapFacts(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('falls back to educationalLevel and about for target groups and subjects')]
    public function testFallsBackToEducationalLevelAndAbout(): void
    {
        $educationEvent = Schema::educationEvent()
            ->educationalLevel([Schema::definedTerm()->name('Gymnasiet')])
            ->about([Schema::definedTerm()->name('NO')]);

        static::assertSame(
            [
                ['label' => 'Target groups', 'value' => 'Gymnasiet'],
                ['label' => 'Subjects and areas', 'value' => 'NO'],
            ],
            (new MapFacts(static::wpService()))->map($educationEvent),
        );
    }

    private static function wpService(): _x
    {
        return new class implements _x {
            public function _x(string $text, string $context, string $domain = 'default'): string
            {
                return $text;
            }
        };
    }
}
