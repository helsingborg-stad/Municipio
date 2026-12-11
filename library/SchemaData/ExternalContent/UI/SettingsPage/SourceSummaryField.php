<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

use Municipio\HooksRegistrar\Hookable;
use Municipio\ProgressReporter\UI\AdminProgressActionButton;
use Municipio\ProgressReporter\UI\AdminProgressActionButtonConfig;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Rest\AjaxTestSource;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\EscHtml;
use WpService\Contracts\WpGetSchedules;

/**
 * Fills the summary sub field of each saved source on the settings page with a
 * one line description and a button that tests the saved source.
 *
 * The summary field is the repeater's collapsed target, so ACF keeps it visible
 * when a row is collapsed. The values are only added when the field is rendered,
 * so get_field() and the sync are not affected.
 */
class SourceSummaryField implements Hookable
{
    public const SOURCES_FIELD_KEY  = 'field_66da923803552';
    public const SUMMARY_FIELD_KEY  = 'field_693a1c0e5b7f1';
    public const RULES_FIELD_KEY    = 'field_67c940e8a3f5d';
    public const OPERATOR_FIELD_KEY = 'field_67c9413ba3f5f';

    /**
     * Constructor.
     *
     * @param SourceConfigInterface[] $sourceConfigs The saved source configs.
     */
    public function __construct(
        private array $sourceConfigs,
        private AdminProgressActionButton $progressActionButton,
        private AddAction&AddFilter&EscHtml&WpGetSchedules&__ $wpService,
    ) {}

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addFilter('acf/prepare_field/key=' . self::SOURCES_FIELD_KEY, [$this, 'addSummaries']);
        $this->wpService->addAction('acf/render_field/key=' . self::SUMMARY_FIELD_KEY, [$this, 'renderSummary']);
    }

    /**
     * Add a summary value to each row of the sources repeater.
     *
     * @param array|false $field The sources repeater field.
     * @return array|false
     */
    public function addSummaries(array|false $field): array|false
    {
        if (!is_array($field) || !is_array($field['value'] ?? null)) {
            return $field;
        }

        $reader  = new SourceRowReader($field);
        $summary = new SourceSummary(
            array_map(static fn(array $schedule) => (string) $schedule['display'], $this->wpService->wpGetSchedules()),
            $reader->getOperatorLabels(),
            $this->wpService,
        );

        foreach (array_filter($field['value'], 'is_array') as $index => $row) {
            $source = $reader->read($row);

            $field['value'][$index][self::SUMMARY_FIELD_KEY] = [
                'summary'  => $summary->describe($source),
                'postType' => is_string($source['post_type'] ?? null) ? $source['post_type'] : '',
            ];
        }

        return $field;
    }

    /**
     * Render the summary and the test button of one source.
     *
     * @param array $field The summary sub field, with the value added by addSummaries().
     */
    public function renderSummary(array $field): void
    {
        $value = is_array($field['value'] ?? null) ? $field['value'] : ['summary' => '', 'postType' => ''];

        if ($value['summary'] !== '') {
            echo '<p><strong>' . $this->wpService->escHtml($value['summary']) . '</strong></p>';
        }

        if (!$this->hasSavedSource($value['postType'])) {
            echo '<p>' . $this->wpService->escHtml($this->wpService->__('Save the settings to test this source.', 'municipio')) . '</p>';
            return;
        }

        echo $this->progressActionButton->renderGet(new AdminProgressActionButtonConfig(
            action: AjaxTestSource::ACTION,
            label: $this->wpService->__('Test source', 'municipio'),
            parameters: ['post_type' => $value['postType']],
        ));
    }

    /**
     * Whether there is a saved source config for the post type.
     */
    private function hasSavedSource(string $postType): bool
    {
        $savedPostTypes = array_map(static fn(SourceConfigInterface $config) => $config->getPostType(), $this->sourceConfigs);

        return in_array($postType, $savedPostTypes, true);
    }
}
