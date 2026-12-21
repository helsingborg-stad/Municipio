<?php

define('MUNICIPIO_PATH', get_template_directory() . '/');
define('MUNICIPIO_STYLEGUIDE_PATH', MUNICIPIO_PATH . 'Styleguide/');

require_once MUNICIPIO_PATH . '/library/Bootstrap.php';

add_action('after_setup_theme', function () {
    load_theme_textdomain('municipio', get_template_directory() . '/languages');
});
