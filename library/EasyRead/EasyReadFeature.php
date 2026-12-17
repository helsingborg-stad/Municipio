<?php

declare(strict_types=1);

namespace Municipio\EasyRead;

use AcfService\AcfService;
use Municipio\EasyRead\Admin\AcfLocationRules;
use Municipio\EasyRead\Config\EasyReadConfig;
use Municipio\EasyRead\Content\AcfAlternativeContentRepository;
use Municipio\EasyRead\Content\ContentSwitcher;
use Municipio\EasyRead\Content\CurrentUrl;
use Municipio\EasyRead\Migration\LegacyPluginConflictGuard;
use Municipio\EasyRead\Request\NativeReadableRequest;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;
use WpService\WpService;

/**
 * Composes the built-in easy-read feature.
 */
final class EasyReadFeature
{
    public function __construct(
        private WpService $wpService,
        private AcfService $acfService,
        private PostTypeSettingsRepositoryInterface $postTypeSettings,
    ) {}

    public function enable(): void
    {
        if ((new LegacyPluginConflictGuard($this->wpService))->deactivateConflictingPlugin()) {
            return;
        }

        $config = new EasyReadConfig($this->postTypeSettings);

        $this->wpService->addFilter('Municipio/AcfExportManager/autoExport', [$this, 'registerAcfExports']);
        (new AcfLocationRules($this->wpService, $config))->addHooks();
        (new ContentSwitcher(
            $this->wpService,
            new AcfAlternativeContentRepository($this->acfService, $config),
            $config,
            new NativeReadableRequest($config),
            new CurrentUrl($this->wpService),
        ))->addHooks();
    }

    /**
     * Keeps Easy Read field groups in Municipio's shared ACF import/export flow.
     *
     * @param array<string, string> $autoExportIds
     * @return array<string, string>
     */
    public function registerAcfExports(array $autoExportIds): array
    {
        $autoExportIds['easy-reading'] = 'group_58eb4fce51bb7';

        return $autoExportIds;
    }
}
