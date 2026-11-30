<?php

namespace Municipio\Integrations\Litespeed\Cache;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PurgePrivateCacheOnUserMetaUpdateTest extends TestCase
{
    private const CURRENT_USER_ID = 2;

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

    #[TestDox('purges the private cache once when $metaKey is updated for the current user')]
    #[DataProvider('userEditableMetaKeys')]
    public function testPurgesPrivateCacheForUserEditableMetaKeys(string $metaKey): void
    {
        $wpService = $this->createWpService();
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->purgePrivateCacheOnMetaUpdate(1, self::CURRENT_USER_ID, $metaKey);

        $this->assertCount(1, $wpService->methodCalls['doAction']);
        $this->assertSame('litespeed_purge_private_all', $wpService->methodCalls['doAction'][0][0]);
    }

    #[TestDox('does not purge the private cache for other meta keys')]
    public function testDoesNotPurgeForOtherMetaKeys(): void
    {
        $wpService = $this->createWpService();
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->purgePrivateCacheOnMetaUpdate(1, self::CURRENT_USER_ID, 'likedPosts');

        $this->assertEmpty($wpService->methodCalls['doAction'] ?? []);
    }

    #[TestDox('does not purge the private cache when the meta belongs to another user')]
    public function testDoesNotPurgeForOtherUsers(): void
    {
        $wpService = $this->createWpService();
        $sut = new PurgePrivateCacheOnUserMetaUpdate($wpService);

        $sut->purgePrivateCacheOnMetaUpdate(1, self::CURRENT_USER_ID + 1, 'privatePostsModule');

        $this->assertEmpty($wpService->methodCalls['doAction'] ?? []);
    }

    public static function userEditableMetaKeys(): array
    {
        return [
            'privatePostsModule' => ['privatePostsModule'],
            'manualInputs'       => ['manualInputs'],
        ];
    }

    private function createWpService(): FakeWpService
    {
        return new FakeWpService([
            'doAction'         => null,
            'getCurrentUserId' => self::CURRENT_USER_ID,
        ]);
    }
}
