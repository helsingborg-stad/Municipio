<?php

namespace Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType;

use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolverInterface;
use WpService\Contracts\__;
use WpService\Contracts\_x;
use WpService\Contracts\ApplyFilters;

/**
 * Class TaxonomiesFromSchemaType
 *
 * This class is responsible for creating taxonomies based on the schema type.
 * It uses a factory to create taxonomies and a resolver to map schema types to post types.
 */
class TaxonomiesFromSchemaType implements TaxonomiesFromSchemaTypeInterface
{
    /**
     * TaxonomiesFromSchemaType constructor.
     *
     * @param TaxonomyFactoryInterface $taxonomyFactory The factory to create taxonomies.
     * @param SchemaToPostTypeResolverInterface $schemaToPostTypeResolver The resolver to map schema types to post types.
     */
    public function __construct(
        private TaxonomyFactoryInterface $taxonomyFactory,
        private SchemaToPostTypeResolverInterface $schemaToPostTypeResolver,
        private __&_x&ApplyFilters $wpService,
    ) {}

    /**
     * Create taxonomies based on the schema type.
     *
     * @param string $schemaType The schema type for which to create taxonomies.
     * @return array An array of TaxonomyInterface objects.
     */
    public function create(string $schemaType): array
    {
        $taxonomies = [
            'JobPosting' => $this->getJobPostingTaxonomies(),
            'Event' => $this->getEventTaxonomies(),
            'EducationEvent' => (new EducationEventTaxonomies($this->taxonomyFactory, $this->schemaToPostTypeResolver, $this->wpService))->create(),
            'Project' => $this->getProjectTaxonomies(),
            'ExhibitionEvent' => $this->getExhibitionEventTaxonomies(),
            'ElementarySchool' => $this->getElementarySchoolTaxonomies(),
            'Preschool' => $this->getPreschoolTaxonomies(),
        ][$schemaType] ?? [];

        if (in_array($schemaType, ['SponsorDemand', 'SponsorOffer'], true)) {
            $taxonomies = $this->getSponsorTaxonomies($schemaType);
        }

        $taxonomies = $this->wpService->applyFilters(
            'Municipio/Schema/Taxonomy/' . $schemaType,
            $taxonomies,
            $schemaType,
            $this->taxonomyFactory,
            $this->schemaToPostTypeResolver,
        );

        if (!is_array($taxonomies)) {
            return [];
        }

        return $taxonomies;
    }

    private function getSponsorTaxonomies(string $schemaType): array
    {
        $postTypes = array_unique(array_merge(
            $this->schemaToPostTypeResolver->resolve('SponsorDemand'),
            $this->schemaToPostTypeResolver->resolve('SponsorOffer'),
        ));
        $taxonomies = [new TaxonomyFilteredBySubProperty(
            $this->taxonomyFactory->create(
                $schemaType,
                'keywords.name',
                array_values($postTypes),
                $this->wpService->__('Resources', 'municipio'),
                $this->wpService->__('Resource', 'municipio'),
            ),
            'keywords',
            'inDefinedTermSet.name',
            'resource',
            'sponsor_resource',
        )];

        // Demands carry activities on the seeking organization, offers on the offer itself.
        $activitiesPath = $schemaType === 'SponsorDemand' ? '@reverse.seeks.keywords' : 'keywords';
        $taxonomies[] = new TaxonomyFilteredBySubProperty(
            $this->taxonomyFactory->create(
                $schemaType,
                $activitiesPath . '.name',
                array_values($postTypes),
                $this->wpService->__('Activities', 'municipio'),
                $this->wpService->__('Activity', 'municipio'),
            ),
            $activitiesPath,
            'inDefinedTermSet.name',
            'activity',
            'sponsor_activity',
        );

        return $taxonomies;
    }

    /**
     * Get taxonomies for ExhibitionEvent schema type.
     *
     * @return array An array of TaxonomyInterface objects for ExhibitionEvent.
     */
    private function getExhibitionEventTaxonomies(): array
    {
        return [
            new TaxonomyFilteredBySubProperty(
                $this->createTaxonomy(
                    'ExhibitionEvent',
                    'keywords.name', 
                    $this->wpService->_x('Status', 'ExhibitionEvent taxonomy name (plural)', 'municipio'),
                    $this->wpService->_x('Status', 'ExhibitionEvent taxonomy name', 'municipio'),
                    ['show_admin_column' => true]
                ),
                'keywords',
                'inDefinedTermSet.name',
                'event_status',
            ),
        ];
    }

    /**
     * Get taxonomies for JobPosting schema type.
     *
     * @return array An array of TaxonomyInterface objects for JobPosting.
     */
    private function getJobPostingTaxonomies(): array
    {
        return [
            $this->createTaxonomy('JobPosting', 'relevantOccupation', $this->wpService->__('Job Categories', 'municipio'), $this->wpService->__('Job Category', 'municipio')),
            $this->createTaxonomy('JobPosting', 'validThrough', $this->wpService->__('Latest Application Dates', 'municipio'), $this->wpService->__('Latest Application Date', 'municipio')),
            $this->createTaxonomy('JobPosting', 'employmentType', $this->wpService->__('Employment Types', 'municipio'), $this->wpService->__('Employment Type', 'municipio')),
        ];
    }

    /**
     * Get taxonomies for Event schema type.
     *
     * @return array An array of TaxonomyInterface objects for Event.
     */
    private function getEventTaxonomies(): array
    {
        return [
            $this->createTaxonomy('Event', 'keywords.name', $this->wpService->__('Event Tags', 'municipio'), $this->wpService->__('Event Tag', 'municipio'), ['show_admin_column' => true]),
            $this->createTaxonomy('Event', 'physicalAccessibilityFeatures', $this->wpService->__('Physical Accessibility Features', 'municipio'), $this->wpService->__('Physical Accessibility Feature', 'municipio')),
            // Keywords are split by term set. 'audience'/'category' come from the headless event API,
            // 'event_categories' from the legacy event API (its 'user_groups' are organizers, not audiences).
            new TaxonomyFilteredBySubProperty(
                $this->createTaxonomy('Event', 'keywords.name', $this->wpService->__('Audiences', 'municipio'), $this->wpService->__('Audience', 'municipio'), ['show_admin_column' => true]),
                'keywords',
                'inDefinedTermSet.name',
                'audience',
                'event_audience',
            ),
            new TaxonomyFilteredBySubProperty(
                $this->createTaxonomy('Event', 'keywords.name', $this->wpService->__('Categories', 'municipio'), $this->wpService->__('Category', 'municipio'), ['show_admin_column' => true]),
                'keywords',
                'inDefinedTermSet.name',
                ['category', 'event_categories'],
                'event_category',
            ),
            new TaxonomyWithMappedTermValues(
                $this->createTaxonomy('Event', 'isAccessibleForFree', $this->wpService->__('Prices', 'municipio'), $this->wpService->__('Price', 'municipio')),
                ['true' => $this->wpService->_x('Free', 'Event price term', 'municipio')],
                'event_price',
            ),
        ];
    }

    /**
     * Get taxonomies for Project schema type.
     *
     * @return array An array of TaxonomyInterface objects for Project.
     */
    private function getProjectTaxonomies(): array
    {
        return [
            $this->createTaxonomy('Project', 'department', $this->wpService->__('Project Departments', 'municipio'), $this->wpService->__('Project Department', 'municipio')),
            $this->createTaxonomy('Project', '@meta.category', $this->wpService->__('Project Categories', 'municipio'), $this->wpService->__('Project Category', 'municipio')),
            $this->createTaxonomy('Project', '@meta.technology', $this->wpService->__('Project Technologies', 'municipio'), $this->wpService->__('Project Technology', 'municipio')),
            $this->createTaxonomy('Project', 'status', $this->wpService->__('Project Statuses', 'municipio'), $this->wpService->__('Project Status', 'municipio')),
        ];
    }

    /**
     * Get taxonomies for ElementarySchool schema type.
     *
     * @return array An array of TaxonomyInterface objects for ElementarySchool.
     */
    private function getElementarySchoolTaxonomies(): array
    {
        return [
            $this->createTaxonomy('ElementarySchool', 'keywords.name', $this->wpService->__('Unique selling points', 'municipio'), $this->wpService->__('Unique selling point', 'municipio'), ['show_admin_column' => true]),
            $this->createTaxonomy('ElementarySchool', 'areaServed', $this->wpService->__('Areas served', 'municipio'), $this->wpService->__('Area served', 'municipio'), ['show_admin_column' => true]),
            $this->createTaxonomy('ElementarySchool', 'hasOfferCatalog.itemListElement', $this->wpService->__('Grades', 'municipio'), $this->wpService->__('Grade', 'municipio'), ['show_admin_column' => true]),
        ];
    }

    /**
     * Get taxonomies for Preschool schema type.
     *
     * @return array An array of TaxonomyInterface objects for Preschool.
     */
    private function getPreschoolTaxonomies(): array
    {
        return [
            $this->createTaxonomy('Preschool', 'keywords.name', $this->wpService->__('Unique selling points', 'municipio'), $this->wpService->__('Unique selling point', 'municipio'), ['show_admin_column' => true]),
            $this->createTaxonomy('Preschool', 'areaServed', $this->wpService->__('Areas served', 'municipio'), $this->wpService->__('Area served', 'municipio'), ['show_admin_column' => true]),
            $this->createTaxonomy('Preschool', 'numberOfGroups', $this->wpService->_x('Number of groups', 'Preschool', 'municipio'), $this->wpService->_x('Number of groups', 'Preschool', 'municipio'), ['show_admin_column' => true]),
        ];
    }

    /**
     * Create a taxonomy based on the schema type and property.
     *
     * @param string $schemaType The schema type for the taxonomy.
     * @param string $schemaProperty The schema property for the taxonomy.
     * @param string $label The label for the taxonomy.
     * @param string $singularLabel The singular label for the taxonomy.
     * @return TaxonomyInterface The created taxonomy.
     */
    private function createTaxonomy(
        string $schemaType,
        string $schemaProperty,
        string $label,
        string $singularLabel,
        array $args = [],
    ): TaxonomyInterface {
        return $this->taxonomyFactory->create(
            $schemaType,
            $schemaProperty,
            $this->schemaToPostTypeResolver->resolve($schemaType),
            $label,
            $singularLabel,
            $args,
        );
    }
}
