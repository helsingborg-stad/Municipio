<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Private;

use WpService\Contracts\SanitizeTitle;

/**
 * Resolves the key that a private posts module stores each user's choice of posts under.
 */
class PrivateMetaKeyResolver
{
    /**
     * Constructor.
     */
    public function __construct(
        private SanitizeTitle $wpService,
    ) {}

    /**
     * Resolve the key: the sanitized custom meta key when one is set, otherwise the module ID.
     *
     * @param array $fields The fields of the module.
     */
    public function resolve(array $fields, int $moduleId): string
    {
        $customKey = $fields['save_as_custom_meta_key'] ?? '';
        $sanitizedCustomKey = is_string($customKey) && $customKey !== '' ? $this->wpService->sanitizeTitle($customKey) : '';

        return $sanitizedCustomKey !== '' ? $sanitizedCustomKey : (string) $moduleId;
    }
}
