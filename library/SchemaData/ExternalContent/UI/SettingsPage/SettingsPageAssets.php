<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

use Municipio\HooksRegistrar\Hookable;
use Municipio\SchemaData\ExternalContent\Rest\AjaxPreviewSource;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AdminUrl;
use WpService\Contracts\WpCreateNonce;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * Loads the script and styles that make the external content settings page
 * easier to scan (collapsible sources with summaries) and let editors test a
 * source before saving.
 */
class SettingsPageAssets implements Hookable
{
    public const PAGE_HOOK_SUFFIX = 'settings_page_mun-external-content-settings';

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AdminUrl&WpCreateNonce&__ $wpService,
        private EnqueueManagerInterface $enqueue,
    ) {}

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    /**
     * Enqueue the assets on the settings page only.
     */
    public function enqueue(string $hookSuffix): void
    {
        if ($hookSuffix !== self::PAGE_HOOK_SUFFIX) {
            return;
        }

        $this->enqueue
            ->add('js/external-content-settings.js', ['acf-input'])
            ->with()
            ->translation('municipioExternalContentSettings', [
                'ajaxUrl' => $this->wpService->adminUrl('admin-ajax.php'),
                'action'  => AjaxPreviewSource::ACTION,
                'nonce'   => $this->wpService->wpCreateNonce(AjaxPreviewSource::ACTION),
                'i18n'    => $this->getStrings(),
            ]);

        $this->enqueue->add('css/external-content-settings.css');
    }

    /**
     * Get the strings used by the script. %s and %d are replaced in order.
     *
     * @return array<string, string>
     */
    private function getStrings(): array
    {
        return [
            'testSource'       => $this->wpService->__('Test source', 'municipio'),
            'testAll'          => $this->wpService->__('Test all sources', 'municipio'),
            'expandAll'        => $this->wpService->__('Expand all', 'municipio'),
            'collapseAll'      => $this->wpService->__('Collapse all', 'municipio'),
            'newSource'        => $this->wpService->__('New source', 'municipio'),
            'noRules'          => $this->wpService->__('no filter rules', 'municipio'),
            'oneRule'          => $this->wpService->__('1 filter rule', 'municipio'),
            // translators: %d: number of filter rules.
            'manyRules'        => $this->wpService->__('%d filter rules', 'municipio'),
            'relationAll'      => $this->wpService->__('match all', 'municipio'),
            'relationAny'      => $this->wpService->__('match any', 'municipio'),
            'relationAllLabel' => $this->wpService->__('All of:', 'municipio'),
            'relationAnyLabel' => $this->wpService->__('Any of:', 'municipio'),
            'statusUntested'   => $this->wpService->__('Not tested', 'municipio'),
            'statusTesting'    => $this->wpService->__('Testing…', 'municipio'),
            // translators: %s: number of objects that match the filter.
            'statusObjects'    => $this->wpService->__('%s objects', 'municipio'),
            'statusError'      => $this->wpService->__('Error', 'municipio'),
            'statusStale'      => $this->wpService->__('Changed since test', 'municipio'),
            'testing'          => $this->wpService->__('Reading the source with the current settings. Nothing is saved or synced.', 'municipio'),
            // translators: Shown after the number of matching objects. %s: total number of objects in the source.
            'matchedOfTotal'   => $this->wpService->__('of %s objects in the source match the filter.', 'municipio'),
            'generatedQuery'   => $this->wpService->__('Typesense filter:', 'municipio'),
            'noMatches'        => $this->wpService->__('No objects match. Check the filter rules.', 'municipio'),
            // translators: %d: number of sample objects shown.
            'samplesHeading'   => $this->wpService->__('First %d matching objects', 'municipio'),
            'untitled'         => $this->wpService->__('(no name)', 'municipio'),
            'unknownError'     => $this->wpService->__('The source could not be tested.', 'municipio'),
        ];
    }
}
