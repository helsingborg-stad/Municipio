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
            ->audience([Schema::educationalAudience()->audienceType('Mellanstadiet (4–6)')->description('Endast årskurs 6.')]);

        static::assertSame(
            [
                ['label' => 'Target groups', 'value' => 'Mellanstadiet (4–6), Högstadiet (7–9)'],
                ['label' => 'Subjects and areas', 'value' => 'Trygghet, hälsa och studiero'],
                ['label' => 'Staff roles', 'value' => 'Skolledare'],
                ['label' => 'Participants', 'value' => 'Utan elever'],
                ['label' => 'Target group, comment', 'value' => 'Endast årskurs 6.'],
            ],
            (new MapFacts(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('reads target groups from the audiences, with their shared description once as the comment')]
    public function testReadsTargetGroupsFromAudience(): void
    {
        $educationEvent = Schema::educationEvent()->audience([
            Schema::educationalAudience()->audienceType('Fritidshem')->description('Endast för årskurs 5.'),
            Schema::educationalAudience()->audienceType('Mellanstadiet (4–6)')->description('Endast för årskurs 5.'),
        ]);

        static::assertSame(
            [
                ['label' => 'Target groups', 'value' => 'Fritidshem, Mellanstadiet (4–6)'],
                ['label' => 'Target group, comment', 'value' => 'Endast för årskurs 5.'],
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
