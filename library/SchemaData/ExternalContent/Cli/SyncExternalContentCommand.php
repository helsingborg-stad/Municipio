<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Cli;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\SyncHandler\SyncHandlerInterface;
use Municipio\SchemaData\ExternalContent\SyncHandler\SyncInProgress\PostTypeSyncInProgressInterface;

/**
 * Imports the posts of a post type from its source.
 */
class SyncExternalContentCommand
{
    /**
     * @param SourceConfigInterface[] $sourceConfigs
     */
    public function __construct(
        private array $sourceConfigs,
        private SyncHandlerInterface $syncHandler,
        private PostTypeSyncInProgressInterface $inProgress,
    ) {
    }

    /**
     * Register the WP-CLI sync command, and its former name `external-content` so existing scripts keep working.
     */
    public function register(): void
    {
        $this->callWpCli('add_command', 'municipio import sync', [$this, 'sync']);
        $this->callWpCli('add_command', 'municipio external-content sync', [$this, 'sync']);
    }

    /**
     * Import the posts of a post type from its source.
     *
     * ## OPTIONS
     *
     * <post_type>
     * : The post type to sync, as listed by `wp municipio import list`.
     *
     * [--force]
     * : Re-sync every object, even ones whose source data checksum is unchanged since the last sync.
     *
     * ## EXAMPLES
     *
     *     wp municipio import sync place
     *     wp municipio import sync place --force
     */
    public function sync(array $arguments, array $associativeArguments): void
    {
        $postType = $arguments[0] ?? null;

        if (!is_string($postType) || $postType === '' || !$this->hasSourceConfigForPostType($postType)) {
            $this->callWpCli('error', sprintf(
                'Post type "%s" is not imported from a source.',
                is_string($postType) ? $postType : '',
            ));
            return;
        }

        if ($this->inProgress->isInProgress($postType)) {
            $this->callWpCli('error', sprintf('Sync already in progress for post type "%s".', $postType));
            return;
        }

        $force = isset($associativeArguments['force']);

        $this->inProgress->setInProgress($postType, true);

        try {
            $this->callWpCli('log', sprintf(
                'Syncing "%s" from remote source%s...',
                $postType,
                $force ? ' (forcing update of all posts)' : '',
            ));
            $this->syncHandler->sync($postType, null, $force);
        } finally {
            $this->inProgress->setInProgress($postType, false);
        }

        $this->callWpCli('success', sprintf('Sync completed for post type "%s".', $postType));
    }

    /**
     * Check whether a source config exists for the given post type.
     */
    private function hasSourceConfigForPostType(string $postType): bool
    {
        foreach ($this->sourceConfigs as $config) {
            if ($config->getPostType() === $postType) {
                return true;
            }
        }

        return false;
    }

    /**
     * Invoke the WP-CLI runtime without requiring its classes in web requests.
     */
    private function callWpCli(string $method, mixed ...$arguments): mixed
    {
        return call_user_func_array(['WP_CLI', $method], $arguments);
    }
}
