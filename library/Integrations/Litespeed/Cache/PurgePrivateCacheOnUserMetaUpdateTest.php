<?php

namespace Municipio\Integrations\Litespeed\Cache;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PurgePrivateCacheOnUserMetaUpdateTest extends TestCase
{
    #[TestDox('addHooks() hooks into added_user_meta and updated_user_meta')]
    public function testAddHooksRegistersUserMetaActions(): void
    {
        $wpService = new FakeWpService(['addAction' => true]);
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->addHooks();

        $hooks = array_column($wpService->methodCalls['addAction'], 0);
        $this->assertContains('added_user_meta', $hooks);
        $this->assertContains('updated_user_meta', $hooks);
    }

    #[TestDox('purges the private cache once when $metaKey is updated')]
    #[DataProvider('userEditableMetaKeys')]
    public function testPurgesPrivateCacheForUserEditableMetaKeys(string $metaKey): void
    {
        $wpService = new FakeWpService(['doAction' => null]);
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->purgePrivateCacheOnMetaUpdate(1, 2, $metaKey);

        $this->assertCount(1, $wpService->methodCalls['doAction']);
        $this->assertSame('litespeed_purge_private_all', $wpService->methodCalls['doAction'][0][0]);
    }

    #[TestDox('does not purge the private cache for other meta keys')]
    public function testDoesNotPurgeForOtherMetaKeys(): void
    {
        $wpService = new FakeWpService(['doAction' => null]);
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->purgePrivateCacheOnMetaUpdate(1, 2, 'likedPosts');

        $this->assertEmpty($wpService->methodCalls['doAction'] ?? []);
    }

    public static function userEditableMetaKeys(): array
    {
        return [
            'privatePostsModule' => ['privatePostsModule'],
            'manualInputs'       => ['manualInputs'],
        ];
    }
}
