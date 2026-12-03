<?php

declare(strict_types=1);

namespace Municipio\Styleguide\ComponentAssets;

use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class WordPressAssetEnqueuerTest extends TestCase
{
    public function testEmptyPostsListFilterContainerLoadsAssetsForFutureControls(): void
    {
        // Arrange
        $directory = sys_get_temp_dir() . '/municipio-filter-assets-' . uniqid();
        mkdir($directory);
        file_put_contents($directory . '/manifest.json', json_encode(array_fill_keys([
            'css/components/option.css', 'css/components/select.css', 'js/components/select.js',
            'css/utilities/unlist.css', 'css/utilities/spacing.css', 'css/utilities/z-index.css',
        ], 'built')));
        $paths = [];
        $enqueue = $this->createMock(EnqueueManagerInterface::class);
        $enqueue->method('add')->willReturnCallback(static function (string $path) use (&$paths, $enqueue): EnqueueManagerInterface {
            $paths[] = $path;
            return $enqueue;
        });
        $wpService = new FakeWpService([
            'wpPrintStyles' => static function (): array { echo '<link>'; return []; },
            'wpPrintScripts' => static function (): array { echo '<script></script>'; return []; },
        ]);

        try {
            $assets = new WordPressAssetEnqueuer($enqueue, $wpService, $directory);

            // Act
            $assets->renderStyles('<div data-js-posts-list-taxonomy-filters data-js-posts-list-filter-assets></div>');
            $assets->renderScripts();

            // Assert
            static::assertContains('css/components/option.css', $paths);
            static::assertContains('css/components/select.css', $paths);
            static::assertContains('js/components/select.js', $paths);
            static::assertContains('css/utilities/unlist.css', $paths);
            static::assertContains('css/utilities/spacing.css', $paths);
            static::assertContains('css/utilities/z-index.css', $paths);

            // A plain filter container without configured taxonomies needs no extra assets.
            $paths = [];
            $assetsWithoutTaxonomies = new WordPressAssetEnqueuer($enqueue, $wpService, $directory);
            $assetsWithoutTaxonomies->renderStyles('<div data-js-posts-list-taxonomy-filters></div>');
            $assetsWithoutTaxonomies->renderScripts();
            static::assertSame([], $paths);
        } finally {
            unlink($directory . '/manifest.json');
            rmdir($directory);
        }
    }

    public function testFragmentContextCapturesAndRestoresComponentRegistrations(): void
    {
        $enqueue = $this->createMock(EnqueueManagerInterface::class);
        $wpService = new FakeWpService();
        $source = new WordPressAssetEnqueuer($enqueue, $wpService, sys_get_temp_dir());
        $target = new WordPressAssetEnqueuer($enqueue, $wpService, sys_get_temp_dir());

        $source->beginFragment();
        $source->beginFragment();
        $source->enqueueComponent('collection', ['sass' => ['components' => ['icon']]]);
        $source->enqueueUtility('display');
        $source->enqueueStyle('custom', 'css/custom.css');
        $source->enqueueScript('custom', 'js/custom.js');
        $context = $source->endFragment();
        static::assertSame($context, $source->endFragment());

        $target->beginFragment();
        $target->restoreFragment($context);
        static::assertSame($context, $target->endFragment());
        static::assertSame([], $source->endFragment());
    }

    public function testRenderedComponentAssetsUseWpUtilEnqueue(): void
    {
        $directory = sys_get_temp_dir() . '/municipio-component-assets-' . uniqid();
        mkdir($directory);
        file_put_contents($directory . '/manifest.json', json_encode(array_fill_keys([
            'css/components/button.css',
            'css/components/icon.css',
            'css/components/table.css',
            'css/components/card.css',
            'css/components/fab.css',
            'css/components/acceptance.css',
            'css/components/modal.css',
            'js/components/button.js',
            'js/components/acceptance.js',
            'js/components/modal.js',
            'css/utilities/display.css',
            'css/utilities/preloader.css',
        ], 'built')));
        file_put_contents($directory . '/utility-class-map.json', json_encode([
            'order' => ['display', 'preloader'],
            'classes' => ['u-hidden' => ['display']],
        ]));

        try {
            $paths = [];
            $enqueue = $this->createMock(EnqueueManagerInterface::class);
            $enqueue->method('add')->willReturnCallback(
                static function (string $path) use (&$paths, $enqueue): EnqueueManagerInterface {
                    $paths[] = $path;
                    return $enqueue;
                },
            );
            $wpService = new FakeWpService([
                'wpPrintStyles' => static function (): array { echo '<link>'; return []; },
                'wpPrintScripts' => static function (): array { echo '<script></script>'; return []; },
            ]);

            $customDetector = new class implements MarkupDetectorInterface {
                public function matches(string $markup): bool
                {
                    return str_contains($markup, 'data-custom');
                }

                public function styles(): array
                {
                    return ['custom-card' => 'css/components/card.css'];
                }

                public function components(): array
                {
                    return [];
                }
            };

            $assets = new WordPressAssetEnqueuer($enqueue, $wpService, $directory, [$customDetector]);
            static::assertSame('<link>', $assets->renderStyles(''));
            static::assertSame(['css/utilities/preloader.css'], $paths);
            $paths = [];

            $assets->enqueueComponent('button', ['sass' => ['components' => ['icon']]]);
            $assets->enqueueComponent('button');
            $assets->enqueueMarkupComponents('<div class="c-acceptance c-acceptance--video"><dialog class="c-modal c-modal--is-modal"></dialog></div>');

            static::assertSame('<link>', $assets->renderStyles('<div class="u-hidden c-fab" data-custom><table border="1"><tr><td>Value</td></tr></table></div>'));
            static::assertSame('<script></script>', $assets->renderScripts());
            static::assertSame([
                'css/components/table.css',
                'css/components/card.css',
                'css/components/icon.css',
                'css/components/button.css',
                'css/components/acceptance.css',
                'css/components/modal.css',
                'css/components/fab.css',
                'css/utilities/display.css',
                'css/utilities/preloader.css',
                'js/components/button.js',
                'js/components/acceptance.js',
                'js/components/modal.js',
            ], $paths);
        } finally {
            unlink($directory . '/manifest.json');
            unlink($directory . '/utility-class-map.json');
            rmdir($directory);
        }
    }
}
