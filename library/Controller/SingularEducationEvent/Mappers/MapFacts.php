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
 * set (the taxonomy they come from). Target groups are otherwise read from the
 * audience types, then from educationalLevel, and subjects from about. The
 * target group comment is the audience description, which the transform
 * repeats on each audience, so it is shown once.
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
            $this->wpService->_x('Target groups', 'EducationEvent', 'municipio') => $termsBySet['school-form'] ?? $this->getTargetGroups($educationEvent),
            $this->wpService->_x('Subjects and areas', 'EducationEvent', 'municipio') => $termsBySet['subject'] ?? $this->getTermNames($educationEvent->getProperty('about')),
            $this->wpService->_x('Staff roles', 'EducationEvent', 'municipio') => $termsBySet['staff-role'] ?? [],
            $this->wpService->_x('Participants', 'EducationEvent', 'municipio') => $termsBySet['participants'] ?? [],
            $this->wpService->_x('Target group, comment', 'EducationEvent', 'municipio') => $this->getAudienceProperty($educationEvent, 'description'),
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
    private function getTargetGroups(EducationEvent $educationEvent): array
    {
        $audienceTypes = $this->getAudienceProperty($educationEvent, 'audienceType');

        return $audienceTypes !== [] ? $audienceTypes : $this->getTermNames($educationEvent->getProperty('educationalLevel'));
    }

    /**
     * @return string[] Unique values of the property across the audiences.
     */
    private function getAudienceProperty(EducationEvent $educationEvent, string $property): array
    {
        return array_values(array_unique(Strings::nonEmptyList(array_map(
            static fn(BaseType $audience) => $audience->getProperty($property),
            EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('audience'), BaseType::class),
        ))));
    }
}
