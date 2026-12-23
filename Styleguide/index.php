<?php

use ComponentLibrary\Init as ComponentLibraryInit;
use MunicipioStyleGuide\App;
use MunicipioStyleGuide\Asset;

// Log production errors without exposing paths or traces to visitors.
$debug = PHP_SAPI === 'cli-server' && isset($_GET['debug']);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

if (!function_exists('__')) {
    function __($text, $domain = 'default')
    {
        return $text;
    }
}

define('BASEPATH', dirname(__FILE__) . '/');
require_once BASEPATH . 'config.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';
require BASEPATH . 'Public.php';

$viewPaths = [BASEPATH . 'views', BASEPATH];
$assetEnqueuer = Asset::createEnqueuer();
$bladeService = (new ComponentLibraryInit($viewPaths, $assetEnqueuer))->getEngine();
$app = new App($bladeService, $assetEnqueuer);
$app->run();
