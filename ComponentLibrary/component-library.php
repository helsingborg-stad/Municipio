<?php

/**
 * Plugin Name:       component-library
 * Plugin URI:        (#plugin_url#)
 * Description:       A library of blade components
 * Version: 6.12.0
 * Author:            Eric Rosenborg
 * Author URI:        (#plugin_author_url#)
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       component-library
 * Domain Path:       /languages
 */

define(
    'COMPONENTLIBRARY_PATH',
    function_exists('get_template_directory') ? get_template_directory() . '/ComponentLibrary/' : __DIR__ . '/',
);

if (function_exists('get_template_directory_uri')) {
    define('COMPONENTLIBRARY_URL', get_template_directory_uri() . '/ComponentLibrary');
}

define('COMPONENTLIBRARY_TEMPLATE_PATH', COMPONENTLIBRARY_PATH . 'templates/');

if (function_exists('add_filter')) {
    add_filter(
        'ComponentLibrary/ViewPaths',
        static function ($viewPaths): array {
            return array_values(array_unique(array_merge(
                [COMPONENTLIBRARY_PATH . 'source/php/Component'],
                is_array($viewPaths) ? $viewPaths : [],
            )));
        },
        // Child themes load first. Register before their default-priority overrides.
        9,
    );
}

require_once COMPONENTLIBRARY_PATH . 'Public.php';
