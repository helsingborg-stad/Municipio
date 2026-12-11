<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Rest;

use Municipio\ProgressReporter\AjaxAction\AbstractProgressAjaxAction;
use Municipio\ProgressReporter\AjaxAction\ProgressAjaxActionConfig;
use Municipio\ProgressReporter\AjaxAction\ProgressAjaxActionMessages;
use Municipio\ProgressReporter\ProgressReporterInterface;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewFactoryInterface;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\CheckAjaxReferer;
use WpService\Contracts\CurrentUserCan;
use WpService\Contracts\NumberFormatI18n;

/**
 * Dry runs the saved settings of one external content source and reports how
 * many objects a sync would import. Nothing is written: it only reads from the source.
 */
class AjaxTestSource extends AbstractProgressAjaxAction
{
    public const ACTION = 'municipio_external_content_test_source';

    /**
     * Constructor.
     *
     * @param SourceConfigInterface[] $sourceConfigs The saved source configs.
     */
    public function __construct(
        private array $sourceConfigs,
        private SourcePreviewFactoryInterface $previewFactory,
        ProgressReporterInterface $progressReporter,
        private AddAction&CheckAjaxReferer&CurrentUserCan&NumberFormatI18n&__ $translationService,
    ) {
        parent::__construct($translationService, $progressReporter);
    }

    /**
     * @inheritDoc
     */
    protected function actionName(): string
    {
        return self::ACTION;
    }

    /**
     * @inheritDoc
     */
    protected function config(): ProgressAjaxActionConfig
    {
        return new ProgressAjaxActionConfig(
            requiredCapability: 'manage_options',
            messages: new ProgressAjaxActionMessages(
                unauthorized: $this->translationService->__('You are not allowed to test external content sources.', 'municipio'),
                invalidNonce: $this->translationService->__('The request could not be verified. Reload the page and try again.', 'municipio'),
            ),
            nonceAction: self::ACTION,
        );
    }

    /**
     * @inheritDoc
     */
    protected function execute(): string
    {
        $config = $this->findConfig($_GET['post_type'] ?? null);
        $result = $this->previewFactory->create($config)->preview($config);

        $message = sprintf(
            // translators: %1$s: number of objects that match the filter, %2$s: total number of objects in the source.
            $this->translationService->__('%1$s of %2$s objects in the source match the filter.', 'municipio'),
            $this->translationService->numberFormatI18n($result->matched),
            $this->translationService->numberFormatI18n($result->total),
        );

        if ($result->matched === 0) {
            $message .= ' ' . $this->translationService->__('Check the filter rules.', 'municipio');
        }

        if ($result->query !== '') {
            // translators: %s: the Typesense filter_by query.
            $message .= sprintf(' ' . $this->translationService->__('Typesense filter: %s', 'municipio'), $result->query);
        }

        return $message;
    }

    /**
     * Find the saved source config for a post type.
     *
     * @throws \InvalidArgumentException If there is no saved source for the post type.
     */
    private function findConfig(mixed $postType): SourceConfigInterface
    {
        foreach ($this->sourceConfigs as $config) {
            if (is_string($postType) && $config->getPostType() === $postType) {
                return $config;
            }
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        throw new \InvalidArgumentException($this->translationService->__('There is no saved source for this post type. Save the settings first.', 'municipio'));
    }
}
