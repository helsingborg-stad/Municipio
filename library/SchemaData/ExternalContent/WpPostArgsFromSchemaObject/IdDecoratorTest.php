<?php

namespace Municipio\SchemaData\ExternalContent\WpPostArgsFromSchemaObject;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class IdDecoratorTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testClassCanBeInstantiated()
    {
        $factory = new IdDecorator('', '', new WpPostArgsFromSchemaObject(), new FakeWpService());
        $this->assertInstanceOf(IdDecorator::class, $factory);
    }

    #[TestDox('finds existing post regardless of post status')]
    public function testFindsExistingPostRegardlessOfPostStatus()
    {
        $wpService = new FakeWpService(['getPosts' => [123]]);
        $decorator = new IdDecorator('post', 'source', new WpPostArgsFromSchemaObject(), $wpService);

        $decorator->transform(Schema::thing()->setProperty('@id', 'origin-1'));

        $this->assertSame('any', $wpService->methodCalls['getPosts'][0][0]['post_status'] ?? null);
    }

    #[TestDox('sets ID of existing post with same origin id and source id')]
    public function testSetsIdOfExistingPost()
    {
        $wpService = new FakeWpService(['getPosts' => [123]]);
        $decorator = new IdDecorator('post', 'source', new WpPostArgsFromSchemaObject(), $wpService);

        $post = $decorator->transform(Schema::thing()->setProperty('@id', 'origin-1'));

        $this->assertSame(123, $post['ID']);
    }
}
