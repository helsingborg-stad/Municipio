<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\controller\secure;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class CookieStrategyTest extends TestCase
{
    #[TestDox('getCookie returns the request cookie when nothing has been set')]
    public function testGetCookieReadsRequestCookie(): void
    {
        $cookieStrategy = new CookieStrategy(['auth' => 'from-browser'], static fn(): bool => true);

        static::assertSame('from-browser', $cookieStrategy->getCookie($this->createConfig()));
    }

    #[TestDox('getCookie returns null when the request has no cookie')]
    public function testGetCookieReturnsNullWithoutRequestCookie(): void
    {
        $cookieStrategy = new CookieStrategy([], static fn(): bool => true);

        static::assertNull($cookieStrategy->getCookie($this->createConfig()));
    }

    #[TestDox('getCookie returns the value set in this request, also when it is cleared')]
    public function testGetCookieReturnsValueSetInRequest(): void
    {
        $cookieStrategy = new CookieStrategy(['auth' => 'from-browser'], static fn(): bool => true);
        $config = $this->createConfig();

        $cookieStrategy->setCookie('new-login', $config);
        static::assertSame('new-login', $cookieStrategy->getCookie($config));

        $cookieStrategy->setCookie('', $config);
        static::assertNull($cookieStrategy->getCookie($config));
    }

    #[TestDox('setCookie sends a secure, http-only cookie')]
    public function testSetCookieSendsSecureCookie(): void
    {
        $sent = [];
        $cookieStrategy = new CookieStrategy([], static function (string $name, string $value, array $options) use (
            &$sent,
        ): bool {
            $sent = [$name, $value, $options];
            return true;
        });

        $cookieStrategy->setCookie('new-login', $this->createConfig());

        static::assertSame('auth', $sent[0]);
        static::assertSame('new-login', $sent[1]);
        static::assertTrue($sent[2]['secure']);
        static::assertTrue($sent[2]['httponly']);
        static::assertSame('Lax', $sent[2]['samesite']);
    }

    private function createConfig(): SecureMunicipioAuthConfigInterface
    {
        $config = $this->createMock(SecureMunicipioAuthConfigInterface::class);
        $config->method('getCookieName')->willReturn('auth');
        $config->method('expires')->willReturn(60);

        return $config;
    }
}
