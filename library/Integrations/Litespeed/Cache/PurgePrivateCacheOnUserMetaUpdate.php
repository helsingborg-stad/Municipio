<?php

namespace Municipio\Integrations\Litespeed\Cache;

use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\AddAction;
use WpService\Contracts\DoAction;
use WpService\Contracts\GetCurrentUserId;

/**
 * Purges the current user's LiteSpeed private cache when user editable module meta changes.
 *
 * The meta is updated through the REST API, which does not trigger any purge.
 * Without this, the user keeps getting the old cached HTML until the private cache expires.
 */
class PurgePrivateCacheOnUserMetaUpdate implements Hookable
{
    /**
     * User meta keys that affect privately cached module output.
     */
    private const META_KEYS = [
        'privatePostsModule',
        'manualInputs',
    ];

    public function __construct(
        private AddAction&DoAction&GetCurrentUserId $wpService,
    ) {}

    /**
     * Register hooks for user meta updates.
     *
     * @return void
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('added_user_meta', [$this, 'purgePrivateCacheOnMetaUpdate'], 10, 3);
        $this->wpService->addAction('updated_user_meta', [$this, 'purgePrivateCacheOnMetaUpdate'], 10, 3);
    }

    /**
     * Purge the private cache if the current user's user editable module data was updated.
     *
     * LiteSpeed responds to the action by adding "X-LiteSpeed-Purge: private,*" to the response,
     * which purges the private cache of the user making the request. Meta updated for another
     * user is therefore skipped, since their private cache would not be affected.
     * If LiteSpeed is not active there is no listener and this does nothing.
     *
     * @param int $metaId Unused, but passed by the hook before the user ID and meta key.
     * @param int $userId
     * @param string $metaKey
     * @return void
     */
    public function purgePrivateCacheOnMetaUpdate(int $metaId, int $userId, string $metaKey): void
    {
        if (!in_array($metaKey, self::META_KEYS, true)) {
            return;
        }

        if ($userId !== $this->wpService->getCurrentUserId()) {
            return;
        }

        $this->wpService->doAction('litespeed_purge_private_all');
    }
}
