<?php

declare(strict_types=1);

namespace Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType;

use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolverInterface;
use WpService\Contracts\__;
use WpService\Contracts\_x;

/**
 * Taxonomies for the EducationEvent schema type.
 *
 * Keywords are split by term set, as sent by the internal offerings API: 'subject', 'staff-role',
 * 'participants', 'offering-type' and 'label'. Target groups come from the audience.
 */
class EducationEventTaxonomies
{
    public function __construct(
        private TaxonomyFactoryInterface $taxonomyFactory,
        private SchemaToPostTypeResolverInterface $schemaToPostTypeResolver,
        private __&_x $wpService,
    ) {}

    /**
     * @return TaxonomyInterface[]
     */
    public function create(): array
    {
        $keywordTaxonomy = fn(string $termSet, string $name, string $label, string $singularLabel, bool $adminColumn = false) => new TaxonomyFilteredBySubProperty(
            $this->createTaxonomy('keywords.name', $label, $singularLabel, ['show_admin_column' => $adminColumn]),
            'keywords',
            'inDefinedTermSet.name',
            $termSet,
            $name,
        );

        return [
            $keywordTaxonomy(
                'subject',
                'education_subject',
                $this->wpService->_x('Subjects', 'EducationEvent taxonomy', 'municipio'),
                $this->wpService->_x('Subject', 'EducationEvent taxonomy', 'municipio'),
                true,
            ),
            new TaxonomyWithName(
                $this->createTaxonomy(
                    'audience.audienceType',
                    $this->wpService->_x('Target groups', 'EducationEvent taxonomy', 'municipio'),
                    $this->wpService->_x('Target group', 'EducationEvent taxonomy', 'municipio'),
                    ['show_admin_column' => true],
                ),
                'education_target_group',
            ),
            $keywordTaxonomy(
                'staff-role',
                'education_staff_role',
                $this->wpService->_x('Staff roles', 'EducationEvent taxonomy', 'municipio'),
                $this->wpService->_x('Staff role', 'EducationEvent taxonomy', 'municipio'),
            ),
            $keywordTaxonomy(
                'participants',
                'education_participants',
                $this->wpService->_x('Student participation', 'EducationEvent taxonomy', 'municipio'),
                $this->wpService->_x('Student participation', 'EducationEvent taxonomy', 'municipio'),
            ),
            $keywordTaxonomy(
                'offering-type',
                'education_offering_type',
                $this->wpService->_x('Offering types', 'EducationEvent taxonomy', 'municipio'),
                $this->wpService->_x('Offering type', 'EducationEvent taxonomy', 'municipio'),
                true,
            ),
            $keywordTaxonomy(
                'label',
                'education_label',
                $this->wpService->_x('Labels', 'EducationEvent taxonomy', 'municipio'),
                $this->wpService->_x('Label', 'EducationEvent taxonomy', 'municipio'),
            ),
            new TaxonomyWithMappedTermValues(
                $this->createTaxonomy('isAccessibleForFree', $this->wpService->__('Prices', 'municipio'), $this->wpService->__('Price', 'municipio')),
                ['true' => $this->wpService->_x('Free', 'Event price term', 'municipio')],
                'education_price',
            ),
        ];
    }

    private function createTaxonomy(string $schemaProperty, string $label, string $singularLabel, array $args = []): TaxonomyInterface
    {
        return $this->taxonomyFactory->create(
            'EducationEvent',
            $schemaProperty,
            $this->schemaToPostTypeResolver->resolve('EducationEvent'),
            $label,
            $singularLabel,
            $args,
        );
    }
}
