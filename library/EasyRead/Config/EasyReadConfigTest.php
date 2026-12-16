<?php

declare(strict_types=1);

namespace Municipio\EasyRead\Config;

use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class EasyReadConfigTest extends TestCase
{
    #[TestDox('preserves the former plugin data keys')]
    public function testPreservesLegacyDataKeys(): void
    {
        $config = new EasyReadConfig(new FakePostTypeSettingsRepository());

        static::assertSame('easy_reading_select', $config->enabledField());
        static::assertSame('easy_reading_content', $config->contentField());
        static::assertSame('readable', $config->readableQueryParameter());
    }

    #[TestDox('easy reading is enabled for the post types that have it turned on on their settings page')]
    public function testIsEnabledForPostType(): void
    {
        $config = new EasyReadConfig(new FakePostTypeSettingsRepository([
            'page' => ['easy_reading' => '1'],
            'post' => ['easy_reading' => '0'],
        ]));

        static::assertTrue($config->isEnabledForPostType('page'));
        static::assertFalse($config->isEnabledForPostType('post'));
        static::assertFalse($config->isEnabledForPostType('event'));
    }
}
