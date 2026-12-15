<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V75;

use Modularity\Editor\ModuleRestController;
use Modularity\ModuleBlockContent;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\CleanPostCache;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetPostTypes;
use WpService\Contracts\UpdateOption;
use WpService\Contracts\WpSavePostRevision;

/** Migrate reusable modules in bounded batches without rewriting ACF metadata. */
final class Version75 implements VersionInterface
{
    private const CURSOR = 'municipio_v75_last_module_id';
    private const BATCH_SIZE = 100;
    private bool $pending = false;

    public function __construct(
        private GetPostTypes&GetOption&UpdateOption&DeleteOption&WpSavePostRevision&CleanPostCache $wpService,
        private \wpdb $db,
    ) {}

    public function hasMore(): bool
    {
        return $this->pending;
    }

    public function upgradeToVersion(): void
    {
        $types = $this->wpService->getPostTypes(['rest_controller_class' => ModuleRestController::class]);
        if (!$types) {
            return;
        }
        foreach ($types as $type) {
            if (!acf_block_uses_post_meta(['name' => 'acf/' . $type])) {
                throw new \RuntimeException("Missing metadata-backed block for {$type}.");
            }
        }

        $lastId = (int) $this->wpService->getOption(self::CURSOR, 0);
        $placeholders = implode(',', array_fill(0, count($types), '%s'));
        $rows = $this->db->get_results($this->db->prepare(
            "SELECT ID, post_type, post_content FROM {$this->db->posts}
             WHERE post_type IN ({$placeholders}) AND ID > %d AND post_status NOT IN ('trash', 'auto-draft')
             ORDER BY ID LIMIT %d",
            [...array_values($types), $lastId, self::BATCH_SIZE + 1],
        ));
        if ($this->db->last_error || !is_array($rows)) {
            throw new \RuntimeException('Could not read modules for Municipio upgrade 75.');
        }

        $this->pending = count($rows) > self::BATCH_SIZE;
        foreach (array_slice($rows, 0, self::BATCH_SIZE) as $row) {
            $lastId = (int) $row->ID;
            $content = ModuleBlockContent::upgrade($row->post_type, $row->post_content);
            if ($content === null) {
                error_log("Municipio upgrade 75 skipped {$row->post_type} #{$lastId}: unrecognized post content.");
                continue;
            }
            if ($content === $row->post_content) {
                continue;
            }

            // Preserve a revision and compare the original bytes so a concurrent edit wins.
            if (is_wp_error($this->wpService->wpSavePostRevision($lastId))) {
                throw new \RuntimeException("Could not save a revision for module #{$lastId}.");
            }
            $updated = $this->db->query($this->db->prepare(
                "UPDATE {$this->db->posts} SET post_content = %s
                 WHERE ID = %d AND post_type = %s AND BINARY post_content = %s",
                $content,
                $lastId,
                $row->post_type,
                $row->post_content,
            ));
            if ($updated !== 1) {
                throw new \RuntimeException("Could not upgrade {$row->post_type} #{$lastId}. Retry the upgrade.");
            }
            $this->wpService->cleanPostCache($lastId);
        }

        if (!$this->pending) {
            $this->wpService->deleteOption(self::CURSOR);
        } elseif (!$this->wpService->updateOption(self::CURSOR, $lastId, false)) {
            throw new \RuntimeException('Could not save progress for Municipio upgrade 75.');
        }
    }
}
