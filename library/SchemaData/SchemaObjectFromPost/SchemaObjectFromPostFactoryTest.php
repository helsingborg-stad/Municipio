<?php

namespace Municipio\SchemaData\SchemaObjectFromPost;

use Municipio\SchemaData\Config\Contracts\TryGetSchemaTypeFromPostType;
use Municipio\SchemaData\SchemaPropertyValueSanitizer\SchemaPropertyValueSanitizerInterface;
use Municipio\SchemaData\Utils\GetSchemaPropertiesWithParamTypesInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WpService\Implementations\FakeWpService;

class SchemaObjectFromPostFactoryTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testClassCanBeInstantiated()
    {
        $this->assertInstanceOf(SchemaObjectFromPostFactory::class, $this->getSUT());
    }

    #[TestDox('create() returns an instance of SchemaObjectFromPostInterface')]
    public function testCreateReturnsInstanceOfSchemaObjectFromPostInterface()
    {
        $this->assertInstanceOf(SchemaObjectFromPostInterface::class, $this->getSUT()->create());
    }

    #[TestDox('created instance resolves schema property types once per schema type')]
    public function testCreatedInstanceResolvesSchemaPropertyTypesOncePerSchemaType()
    {
        $getSchemaPropertiesWithParamTypes = $this->createMock(GetSchemaPropertiesWithParamTypesInterface::class);
        $getSchemaPropertiesWithParamTypes->expects($this->once())
            ->method('getSchemaPropertiesWithParamTypes')
            ->willReturn(['name' => ['string'], 'description' => ['string']]);

        $wpService = new FakeWpService([
            'getPostMeta'             => ['@type' => 'Event', 'name' => 'Name', 'description' => 'Description'],
            'getThePostThumbnailUrl'  => false,
        ]);

        $post            = new WP_Post([]);
        $post->ID        = 1;
        $post->post_type = 'post';

        $schemaObjectFromPost = $this->getSUT($wpService, $getSchemaPropertiesWithParamTypes)->create();
        $schemaObjectFromPost->create($post);
        $schemaObjectFromPost->create($post);
    }

    private function getSUT(
        ?FakeWpService $wpService = null,
        ?GetSchemaPropertiesWithParamTypesInterface $getSchemaPropertiesWithParamTypes = null,
    ): SchemaObjectFromPostFactory {
        return new SchemaObjectFromPostFactory(
            $this->createMock(TryGetSchemaTypeFromPostType::class),
            $wpService ?? new FakeWpService(),
            $getSchemaPropertiesWithParamTypes ?? $this->createMock(GetSchemaPropertiesWithParamTypesInterface::class),
            $this->createMock(SchemaPropertyValueSanitizerInterface::class),
        );
    }
}
