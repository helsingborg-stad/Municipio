<?php

namespace Municipio\SchemaData\Utils\SchemaToPostTypesResolver;

use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\MockObject\MockObject;
use WpService\Contracts\PostTypeExists;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class SchemaToPostTypeResolverTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testCanBeInstantiated(): void
    {
        $resolver = $this->createResolver();
        $this->assertInstanceOf(SchemaToPostTypeResolver::class, $resolver);
    }

    #[TestDox('resolve method returns an empty array for any schema type')]
    public function testResolveReturnsEmptyArray(): void
    {
        $resolver = $this->createResolver();
        $result   = $resolver->resolve('unknown_schema_type');
        $this->assertEmpty($result);
    }

    #[TestDox('resolve method returns the existing post types connected to the schema type')]
    public function testResolveReturnsPostTypes(): void
    {
        $wpServiceMock = $this->getWpServiceMock();
        $wpServiceMock->method('postTypeExists')->willReturnCallback(fn($postType) => $postType !== 'removed');

        $resolver = new SchemaToPostTypeResolver(new FakePostTypeSettingsRepository([
            'post'    => ['schema_type' => 'connected_schema_type'],
            'page'    => ['schema_type' => 'connected_schema_type'],
            'removed' => ['schema_type' => 'connected_schema_type'],
            'event'   => ['schema_type' => 'other_schema_type'],
        ]), $wpServiceMock);

        $this->assertSame(['post', 'page'], $resolver->resolve('connected_schema_type'));
    }

    private function createResolver(): SchemaToPostTypeResolver
    {
        return new SchemaToPostTypeResolver(new FakePostTypeSettingsRepository(), $this->getWpServiceMock());
    }

    /**
     * @return PostTypeExists&MockObject
     */
    private function getWpServiceMock(): PostTypeExists|MockObject
    {
        return $this->createMock(PostTypeExists::class);
    }
}
