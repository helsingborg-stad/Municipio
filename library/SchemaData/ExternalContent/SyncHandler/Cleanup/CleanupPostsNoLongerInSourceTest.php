<?php

namespace Municipio\SchemaData\ExternalContent\SyncHandler\Cleanup;

use PHPUnit\Framework\TestCase;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use WP_Post;
use WpService\Implementations\FakeWpService;

class CleanupPostsNoLongerInSourceTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testClassCanBeInstantiated()
    {
        $cleanup = new CleanupPostsNoLongerInSource('post', new FakeWpService());
        $this->assertInstanceOf(CleanupPostsNoLongerInSource::class, $cleanup);
    }

    #[TestDox('calls getPosts with correct arguments')]
    public function testCallsGetPostsWithCorrectArguments()
    {
        $wpService = new FakeWpService(['getPosts' => []]);
        $cleanup   = new CleanupPostsNoLongerInSource('test_post_type', $wpService);

        $cleanup->cleanup([Schema::thing()->setProperty('@id', '1')]);

        $this->assertEquals('test_post_type', $wpService->methodCalls['getPosts'][0][0]['post_type']);
        $this->assertEquals('originId', $wpService->methodCalls['getPosts'][0][0]['meta_key']);
        $this->assertEquals(['1'], $wpService->methodCalls['getPosts'][0][0]['meta_value']);
    }

    #[TestDox('queries posts of any status so that e.g. scheduled (future) posts are also cleaned up')]
    public function testQueriesPostsOfAnyStatus()
    {
        $wpService = new FakeWpService(['getPosts' => []]);
        $cleanup   = new CleanupPostsNoLongerInSource('test_post_type', $wpService);

        $cleanup->cleanup([Schema::thing()->setProperty('@id', '1')]);

        $this->assertEquals('any', $wpService->methodCalls['getPosts'][0][0]['post_status']);
        $this->assertEquals('ids', $wpService->methodCalls['getPosts'][0][0]['fields']);
    }

    #[TestDox('calls wpDeletePost for each post that is no longer in the source')]
    public function testCallsWpDeletePostForEachPostThatIsNoLongerInTheSource()
    {
        $wpService        = new FakeWpService(['getPosts' => [2], 'wpDeletePost' => new WP_Post([])]);
        $cleanup          = new CleanupPostsNoLongerInSource('post', $wpService);

        $cleanup->cleanup([Schema::thing()->setProperty('@id', '1')]);

        $this->assertCount(1, $wpService->methodCalls['wpDeletePost']);
        $this->assertEquals(2, $wpService->methodCalls['wpDeletePost'][0][0]);
    }

    #[TestDox('does not call wpDeletePost if no posts found that are no longer in the source')]
    public function testDoesNotCallWpDeletePostIfNoPostsFoundThatAreNoLongerInTheSource()
    {
        $wpService = new FakeWpService(['getPosts' => []]);
        $cleanup   = new CleanupPostsNoLongerInSource('post', $wpService);

        $cleanup->cleanup([Schema::thing()->setProperty('@id', '1')]);

        $this->assertArrayNotHasKey('wpDeletePost', $wpService->methodCalls);
    }

    #[TestDox('will not attempt to delete posts if no synced schema objects are provided')]
    public function testWillNotAttemptToDeletePostsIfNoSyncedSchemaObjectsAreProvided()
    {
        $wpService = new FakeWpService(['getPosts' => [2]]);
        $cleanup   = new CleanupPostsNoLongerInSource('post', $wpService);

        $cleanup->cleanup([]);

        $this->assertArrayNotHasKey('wpDeletePost', $wpService->methodCalls);
    }
}
