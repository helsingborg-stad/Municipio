<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V79;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WP_Role;
use WpService\Implementations\FakeWpService;

class Version79Test extends TestCase
{
    #[TestDox('manage_options is the only capability removed, and only from the editor role')]
    public function testRemovesManageOptionsFromEditor(): void
    {
        $role = $this->createMock(WP_Role::class);
        $role->expects($this->once())->method('remove_cap')->with('manage_options');
        $wpService = new FakeWpService(['getRole' => $role]);

        (new Version79($wpService))->upgradeToVersion();

        $this->assertSame([['editor']], $wpService->methodCalls['getRole']);
    }

    #[TestDox('sites without an editor role are left as they are')]
    public function testHandlesMissingEditorRole(): void
    {
        $wpService = new FakeWpService(['getRole' => null]);

        (new Version79($wpService))->upgradeToVersion();

        $this->assertSame([['editor']], $wpService->methodCalls['getRole']);
    }
}
