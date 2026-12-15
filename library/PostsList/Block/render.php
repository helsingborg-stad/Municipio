<?php

use Municipio\Helper\Renderer\ClosureSafeRenderer;
use Municipio\Helper\WpService;
use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolver;

$wpService = WpService::get();
$wpdb = $GLOBALS['wpdb'];

$renderer = new \Municipio\PostsList\Block\PostsListBlockRenderer\PostsListBlockRenderer(
    new \Municipio\PostsList\PostsListFactory($wpService, $wpdb, new SchemaToPostTypeResolver(\Municipio\Helper\PostTypeSettings::get(), $wpService)),
    new ClosureSafeRenderer(\Municipio\Helper\ComponentBladeService::create([\Municipio\PostsList\PostsListFeature::getTemplateDir()], $wpService)),
    $wpService,
);

echo $renderer->render($attributes, $content, $block);
