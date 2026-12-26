<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V79;

use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\GetRole;

/**
 * Removes the manage_options capability from the editor role.
 *
 * The theme used to grant it, and capabilities granted to a role are stored in the database.
 * It gave editors access to the general settings, where they could open up registration with
 * administrator as the default role.
 */
class Version79 implements VersionInterface
{
    /**
     * Constructor.
     *
     * @param GetRole $wpService
     */
    public function __construct(private GetRole $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function upgradeToVersion(): void
    {
        $this->wpService->getRole('editor')?->remove_cap('manage_options');
    }
}
