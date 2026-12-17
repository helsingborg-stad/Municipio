<?php

declare(strict_types=1);

namespace Municipio\Helper;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;

/**
 * Static class to hold the post type settings repository.
 * Use this class when you are unable to pass the repository as a parameter.
 */
class PostTypeSettings
{
    private static ?PostTypeSettingsRepositoryInterface $repository = null;

    /**
     * Set the post type settings repository.
     */
    public static function set(PostTypeSettingsRepositoryInterface $repository): void
    {
        self::$repository = $repository;
    }

    /**
     * Get the post type settings repository.
     *
     * @throws \Exception If the repository has not been set.
     */
    public static function get(): PostTypeSettingsRepositoryInterface
    {
        if (self::$repository === null) {
            throw new \Exception('Post type settings repository not set');
        }

        return self::$repository;
    }
}
