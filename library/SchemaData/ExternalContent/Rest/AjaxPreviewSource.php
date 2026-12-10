<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Rest;

use Municipio\HooksRegistrar\Hookable;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Preview\SourceConfigFromSettings;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewFactoryInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourceSettings;
use Municipio\SchemaData\ExternalContent\Preview\SourceSettingsValidator;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\CheckAjaxReferer;
use WpService\Contracts\CurrentUserCan;
use WpService\Contracts\WpSendJsonError;
use WpService\Contracts\WpSendJsonSuccess;
use WpService\Contracts\WpUnslash;

/**
 * Admin-ajax endpoint that dry runs one external content source from unsaved
 * settings form values. Nothing is written: it only reads from the source.
 */
class AjaxPreviewSource implements Hookable
{
    public const ACTION = 'municipio_external_content_preview';

    /**
     * Constructor.
     */
    public function __construct(
        private SourcePreviewFactoryInterface $previewFactory,
        private SourceSettingsValidator $validator,
        private SourceConfigFromSettings $configFromSettings,
        private AddAction&CheckAjaxReferer&CurrentUserCan&WpSendJsonSuccess&WpSendJsonError&WpUnslash&__ $wpService,
    ) {}

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('wp_ajax_' . self::ACTION, [$this, 'handle']);
    }

    /**
     * Handle the request.
     */
    public function handle(): void
    {
        if (!$this->wpService->checkAjaxReferer(self::ACTION, 'nonce', false)) {
            $this->wpService->wpSendJsonError(['message' => $this->wpService->__('The request could not be verified. Reload the page and try again.', 'municipio')], 403);
            return;
        }

        if (!$this->wpService->currentUserCan('manage_options')) {
            $this->wpService->wpSendJsonError(['message' => $this->wpService->__('You are not allowed to test external content sources.', 'municipio')], 403);
            return;
        }

        $source = json_decode((string) $this->wpService->wpUnslash($_POST['source'] ?? ''), true);

        if (!is_array($source)) {
            $this->wpService->wpSendJsonError(['message' => $this->wpService->__('Missing source settings.', 'municipio')], 400);
            return;
        }

        $this->wpService->wpSendJsonSuccess($this->preview($source));
    }

    /**
     * Preview the source and return the response data.
     *
     * @param array $source The unsaved source settings, keyed by field name.
     * @return array{ok: bool, message?: string, errors?: string[], total?: int, matched?: int, samples?: array, query?: string}
     */
    public function preview(array $source): array
    {
        $settings = new SourceSettings($source);
        $errors   = $this->validator->validate($settings);

        if (!empty($errors)) {
            return ['ok' => false, 'message' => $this->wpService->__('The source settings are incomplete.', 'municipio'), 'errors' => $errors];
        }

        try {
            $config = $this->configFromSettings->create($settings);
            return ['ok' => true] + $this->previewFactory->create($config)->preview($config)->toArray();
        } catch (ExternalContentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $this->wpService->__('The source could not be read.', 'municipio') . ' ' . $e->getMessage()];
        }
    }
}
