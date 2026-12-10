<?php

declare(strict_types=1);

namespace Municipio;

use PHPUnit\Framework\TestCase;

class TemplateBlockCanvasTest extends TestCase
{
    public function testWordPressBlockCanvasIsRecognizedAsBlockTemplate(): void
    {
        if (!defined('ABSPATH')) {
            define('ABSPATH', '/wordpress/');
        }
        if (!defined('WPINC')) {
            define('WPINC', 'wp-includes');
        }

        $template = (new \ReflectionClass(Template::class))->newInstanceWithoutConstructor();

        static::assertSame('block-template', $template->sanitizeViewName(ABSPATH . WPINC . '/template-canvas.php'));
    }
}
