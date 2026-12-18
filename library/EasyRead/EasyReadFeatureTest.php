<?php

declare(strict_types=1);

namespace Municipio\EasyRead;

use AcfService\AcfService;
use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class EasyReadFeatureTest extends TestCase
{
    #[TestDox('registers Easy Read field groups with Municipio ACF import and export')]
    public function testRegistersAcfExportGroups(): void
    {
        $feature = new EasyReadFeature(
            new FakeWpService(),
            $this->createMock(AcfService::class),
            new FakePostTypeSettingsRepository(),
        );

        static::assertSame([
            'easy-reading' => 'group_58eb4fce51bb7',
        ], $feature->registerAcfExports([]));
    }

    #[TestDox('ships importable PHP and JSON definitions for the Easy Read field group')]
    public function testAcfFieldDefinitionsExist(): void
    {
        $fieldDirectory = dirname(__DIR__) . '/AcfFields';

        foreach (['easy-reading'] as $fieldGroup) {
            static::assertFileExists($fieldDirectory . '/php/' . $fieldGroup . '.php');
            static::assertFileExists($fieldDirectory . '/json/' . $fieldGroup . '.json');
        }
    }
}
