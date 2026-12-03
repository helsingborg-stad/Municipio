<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Private;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PrivateMetaKeyResolverTest extends TestCase
{
    #[TestDox('returns the module ID as a string when no custom meta key is set')]
    public function testReturnsModuleIdAsStringWithoutCustomKey()
    {
        $resolver = new PrivateMetaKeyResolver(new FakeWpService(['sanitizeTitle' => static fn(string $title) => $title]));

        static::assertSame('51', $resolver->resolve([], 51));
        static::assertSame('51', $resolver->resolve(['save_as_custom_meta_key' => ''], 51));
    }

    #[TestDox('returns the sanitized custom meta key when it is set')]
    public function testReturnsSanitizedCustomKey()
    {
        $resolver = new PrivateMetaKeyResolver(new FakeWpService(['sanitizeTitle' => static fn(string $title) => strtolower($title)]));

        static::assertSame('my-key', $resolver->resolve(['save_as_custom_meta_key' => 'My-Key'], 51));
    }

    #[TestDox('returns the module ID as a string when the custom meta key sanitizes to nothing')]
    public function testReturnsModuleIdWhenCustomKeySanitizesToNothing()
    {
        $resolver = new PrivateMetaKeyResolver(new FakeWpService(['sanitizeTitle' => '']));

        static::assertSame('51', $resolver->resolve(['save_as_custom_meta_key' => '!!!'], 51));
    }
}
