<?php

declare(strict_types=1);

namespace Municipio\SchemaData;

use AcfService\AcfService;
use Municipio\AcfFieldContentModifiers\AcfFieldContentModifierRegistrarInterface;
use Municipio\AcfFieldContentModifiers\Modifiers\ModifyFieldChoices;
use Municipio\HooksRegistrar\HooksRegistrarInterface;
use Municipio\PostObject\Factory\CreatePostObjectFromWpPost;
use Municipio\PostObject\Factory\PostObjectFromWpPostFactoryInterface;
use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\ExternalContentFeature;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsLinks;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsPages;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;
use Municipio\SchemaData\SchemaObjectFromPost\SchemaObjectFromPostFactory;
use Municipio\SchemaData\SchemaObjectFromPost\SchemaObjectFromPostInterface;
use Municipio\SchemaData\SchemaPropertiesForm\DisableStandardFieldsOnPostsWithSchemaType\DisableStandardFieldsOnPostsWithSchemaType;
use Municipio\SchemaData\SchemaPropertiesForm\FormBuilder\Fields\FieldValue\RegisterFieldValue;
use Municipio\SchemaData\SchemaPropertiesForm\FormBuilder\FormFactory\FormFactory;
use Municipio\SchemaData\SchemaPropertiesForm\SetPostTitleFromSchemaTitle\SetPostTitleFromSchemaTitle;
use Municipio\SchemaData\SchemaPropertiesForm\StoreFormFieldValues\FieldMapper\FieldMapper;
use Municipio\SchemaData\SchemaPropertiesForm\StoreFormFieldValues\NonceValidation\UpdatePostNonceValidatorService;
use Municipio\SchemaData\SchemaPropertyValueSanitizer\SchemaPropertyValueSanitizer;
use Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType\TaxonomiesFromSchemaType;
use Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType\TaxonomyFactory;
use Municipio\SchemaData\Taxonomy\TermFactory;
use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolver;
use Municipio\SchemaData\Utils\SchemaTypesInUse;
use WpCronService\WpCronJob\WpCronJob;
use WpCronService\WpCronJobManager;
use wpdb;
use WpService\WpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * Enables the Schema Data feature in WordPress.
 */
class SchemaDataFeature
{
    /**
     * Constructor.
     *
     * @param WpService $wpService The WordPress service instance.
     * @param AcfService $acfService The ACF service instance.
     * @param HooksRegistrarInterface $hooksRegistrar The hooks registrar.
     * @param AcfFieldContentModifierRegistrarInterface $acfFieldContentModifierRegistrar The ACF field content modifier registrar.
     * @param SchemaDataConfigInterface $schemaDataConfig The schema data config.
     * @param wpdb $wpdb The WordPress database instance.
     * @param PostObjectFromWpPostFactoryInterface $postObjectFactory The post object factory.
     * @param EnqueueManagerInterface $enqueue Enqueues assets.
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings The settings of each post type.
     */
    public function __construct(
        private WpService $wpService,
        private AcfService $acfService,
        private HooksRegistrarInterface $hooksRegistrar,
        private AcfFieldContentModifierRegistrarInterface $acfFieldContentModifierRegistrar,
        private SchemaDataConfigInterface $schemaDataConfig,
        private wpdb $wpdb,
        private PostObjectFromWpPostFactoryInterface $postObjectFactory,
        private EnqueueManagerInterface $enqueue,
        private PostTypeSettingsRepositoryInterface $postTypeSettings,
    ) {}

    /**
     * Enable the Schema Data feature.
     *
     * This method sets up the necessary hooks and filters to enable the Schema Data functionality.
     */
    public function enable(): void
    {
        $this->setupAcfExport();
        $this->setupPostTypeSettingsPages();
        $this->setupSchemaTypeModifiers();
        $this->setupSchemaOutput();
        $this->setupSchemaPropertiesForm();
        $this->setupStandardFieldsDisabling();
        $this->setupPostTitleFromSchema();
        $this->setupFormFieldStorage();
        $this->setupTaxonomies();
        $this->setupCronJobs();
        $this->setupExternalContent();
        $this->setupSearchIndexIntegration();
    }

    /**
     * Setup ACF export functionality.
     */
    private function setupAcfExport(): void
    {
        $this->wpService->addFilter('Municipio/AcfExportManager/autoExport', static function (array $autoExportIds) {
            $autoExportIds['post-type-settings'] = PostTypeSettingsFields::FIELD_GROUP_KEY;
            return $autoExportIds;
        });
    }

    /**
     * Setup the settings page of each post type.
     */
    private function setupPostTypeSettingsPages(): void
    {
        (new PostTypeSettingsPages($this->postTypeSettings, $this->wpService, $this->acfService))->addHooks();
        (new PostTypeSettingsLinks($this->wpService))->addHooks();
    }

    /**
     * Setup schema type modifiers for ACF fields.
     */
    private function setupSchemaTypeModifiers(): void
    {
        $getAllSchemaTypes = new \Municipio\SchemaData\Utils\SchemaTypes();
        $allSchemaTypes = array_combine($getAllSchemaTypes->getSchemaTypes(), $getAllSchemaTypes->getSchemaTypes());
        $this->acfFieldContentModifierRegistrar->registerModifier(
            'field_66da9e4dffa66',
            new ModifyFieldChoices($allSchemaTypes),
        );
    }

    /**
     * Setup schema data output in post head.
     */
    private function setupSchemaOutput(): void
    {
        $this->hooksRegistrar->register(new \Municipio\SchemaData\Utils\OutputPostSchemaJsonInSingleHead(
            $this->getSchemaObjectFromPostFactory(),
            $this->wpService,
        ));
    }

    /**
     * Setup schema properties form registration.
     */
    private function setupSchemaPropertiesForm(): void
    {
        (new \Municipio\SchemaData\SchemaPropertiesForm\Register(
            $this->acfService,
            $this->wpService,
            $this->schemaDataConfig,
            new FormFactory(new RegisterFieldValue($this->wpService), $this->wpService),
            $this->getPostObjectFromWpPostFactory(),
        ))->addHooks();
    }

    /**
     * Setup disabling of standard fields for certain schema types.
     */
    private function setupStandardFieldsDisabling(): void
    {
        (new DisableStandardFieldsOnPostsWithSchemaType(
            ['ExhibitionEvent'],
            ['title', 'editor'],
            $this->schemaDataConfig,
            $this->wpService,
        ))->addHooks();
    }

    /**
     * Setup post title from schema title functionality.
     */
    private function setupPostTitleFromSchema(): void
    {
        (new SetPostTitleFromSchemaTitle($this->getSchemaObjectFromPostFactory(), $this->wpService))->addHooks();
    }

    /**
     * Setup form field storage functionality.
     */
    private function setupFormFieldStorage(): void
    {
        (new \Municipio\SchemaData\SchemaPropertiesForm\StoreFormFieldValues\StoreFormFieldValues(
            $this->wpService,
            $this->schemaDataConfig,
            new UpdatePostNonceValidatorService($this->wpService),
            new FieldMapper($this->acfService),
            (new \Municipio\SchemaData\SchemaPropertiesForm\StoreFormFieldValues\SchemaPropertiesFromMappedFields\SchemaPropertiesFromMappedFieldsFactory())->create(),
            $this->getPostObjectFromWpPostFactory(),
        ))->addHooks();
    }

    /**
     * Setup taxonomies for schema types.
     */
    private function setupTaxonomies(): void
    {
        $taxonomiesFactory = new \Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType\TaxonomiesFactory(
            new TaxonomiesFromSchemaType(new TaxonomyFactory(), new SchemaToPostTypeResolver($this->postTypeSettings, $this->wpService), $this->wpService),
            new SchemaTypesInUse($this->postTypeSettings),
        );

        (new \Municipio\SchemaData\Taxonomy\RegisterTaxonomies($taxonomiesFactory, $this->wpService))->addHooks();
        (new \Municipio\SchemaData\Taxonomy\AddTermsToPostFromSchema($taxonomiesFactory, new TermFactory(), $this->wpService))->addHooks();
    }

    /**
     * Setup cron jobs for cleanup tasks.
     */
    private function setupCronJobs(): void
    {
        $taxonomiesFactory = new \Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType\TaxonomiesFactory(
            new TaxonomiesFromSchemaType(new TaxonomyFactory(), new SchemaToPostTypeResolver($this->postTypeSettings, $this->wpService), $this->wpService),
            new SchemaTypesInUse($this->postTypeSettings),
        );

        $cleanupUnusedTerms = new \Municipio\SchemaData\Taxonomy\CleanupUnusedTerms($taxonomiesFactory, $this->wpService);
        (new WpCronJobManager('municipio_schemadata_', $this->wpService))->register(
            new WpCronJob('cleanup_unused_terms', time(), 'hourly', [$cleanupUnusedTerms, 'cleanupUnusedTerms'], []),
        );
    }

    /**
     * Setup the import feature.
     */
    private function setupExternalContent(): void
    {
        (new ExternalContentFeature(
            $this->wpService,
            $this->acfService,
            $this->acfFieldContentModifierRegistrar,
            $this->schemaDataConfig,
            $this->enqueue,
            $this->postTypeSettings,
        ))->enable();
    }

    private function setupSearchIndexIntegration(): void
    {
        (new \Municipio\SchemaData\ApplySchemaDataToSearchIndexRecord\ApplySchemaTypesToTypesenseSchemaFields($this->wpService))->addHooks();
        (new \Municipio\SchemaData\ApplySchemaDataToSearchIndexRecord\ApplySchemaDataToSearchIndexRecord(
            $this->wpService,
            new \Municipio\SchemaData\ApplySchemaDataToSearchIndexRecord\SchemaFromPostId\SchemaFromPostIdWithDatesAsTimestamps(
                new \Municipio\SchemaData\ApplySchemaDataToSearchIndexRecord\SchemaFromPostId\SchemaFromPostId(
                    $this->wpService,
                    $this->postObjectFactory,
                ),
            ),
        ))->addHooks();
    }

    /**
     * Get the schema object from post factory.
     *
     * @return SchemaObjectFromPostInterface
     */
    private function getSchemaObjectFromPostFactory(): SchemaObjectFromPostInterface
    {
        $getSchemaPropertiesWithParamTypes = new \Municipio\SchemaData\Utils\GetSchemaPropertiesWithParamTypes();

        return (new SchemaObjectFromPostFactory(
            $this->schemaDataConfig,
            $this->wpService,
            $getSchemaPropertiesWithParamTypes,
            new SchemaPropertyValueSanitizer(),
        ))->create();
    }

    /**
     * Get the post object from WP post factory.
     *
     * @return PostObjectFromWpPostFactoryInterface
     */
    private function getPostObjectFromWpPostFactory(): PostObjectFromWpPostFactoryInterface
    {
        return new CreatePostObjectFromWpPost(
            $this->wpService,
            $this->acfService,
            $this->getSchemaObjectFromPostFactory(),
        );
    }
}
