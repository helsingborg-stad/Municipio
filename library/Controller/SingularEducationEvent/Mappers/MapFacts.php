<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use Municipio\Schema\DefinedTerm;
use Municipio\Schema\EducationEvent;
use WpService\Contracts\_x;

/**
 * Maps the facts block: target groups, subjects and areas, staff roles,
 * participants and the target group comment.
 *
 * The terms are read from keywords, grouped by the name of their defined term
 * set (the taxonomy they come from). Target groups and subjects are also read
 * from educationalLevel and about when keywords do not hold them.
 */
class MapFacts implements EducationEventDataMapperInterface
{
    public function __construct(
        private _x $wpService,
    ) {}

    /**
     * @return array<array{label: string, value: string}>
     */
    public function map(EducationEvent $educationEvent): array
    {
        $termsBySet = Keywords::bySet($educationEvent);

        $facts = [
            $this->wpService->_x('Target groups', 'EducationEvent', 'municipio') => $termsBySet['school-form'] ?? $this->getTermNames($educationEvent->getProperty('educationalLevel')),
            $this->wpService->_x('Subjects and areas', 'EducationEvent', 'municipio') => $termsBySet['subject'] ?? $this->getTermNames($educationEvent->getProperty('about')),
            $this->wpService->_x('Staff roles', 'EducationEvent', 'municipio') => $termsBySet['staff-role'] ?? [],
            $this->wpService->_x('Participants', 'EducationEvent', 'municipio') => $termsBySet['participants'] ?? [],
            $this->wpService->_x('Target group, comment', 'EducationEvent', 'municipio') => $this->getAudienceTypes($educationEvent),
        ];

        $mapped = [];

        foreach ($facts as $label => $values) {
            if ($values === []) {
                continue;
            }

            $mapped[] = ['label' => $label, 'value' => implode(', ', $values)];
        }

        return $mapped;
    }

    /**
     * @return string[]
     */
    private function getTermNames(mixed $terms): array
    {
        return Strings::nonEmptyList(array_map(
            static fn(DefinedTerm $term) => $term->getProperty('name'),
            EnsureArrayOf::ensureArrayOf($terms, DefinedTerm::class),
        ));
    }

    /**
     * @return string[]
     */
    private function getAudienceTypes(EducationEvent $educationEvent): array
    {
        return Strings::nonEmptyList(array_map(
            static fn(BaseType $audience) => $audience->getProperty('audienceType'),
            EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('audience'), BaseType::class),
        ));
    }
}
