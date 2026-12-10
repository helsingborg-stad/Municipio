<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\controller\secure;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class CookieStrategyTest extends TestCase
{
    #[TestDox('getCookie returns the request cookie when nothing has been set')]
    public function testGetCookieReadsRequestCookie(): void
    {
        $_COOKIE['auth'] = 'from-browser';

        static::assertSame('from-browser', (new CookieStrategy())->getCookie($this->createConfig()));

        unset($_COOKIE['auth']);
    }

    #[TestDox('getCookie returns the value set in this request, also when it is cleared')]
    #[RunInSeparateProcess]
    public function testGetCookieReturnsValueSetInRequest(): void
    {
        $_COOKIE['auth'] = 'from-browser';
        $cookieStrategy = new CookieStrategy();
        $config = $this->createConfig();

        $cookieStrategy->setCookie('new-login', $config);
        static::assertSame('new-login', $cookieStrategy->getCookie($config));

        $cookieStrategy->setCookie('', $config);
        static::assertNull($cookieStrategy->getCookie($config));
    }

    private function createConfig(): SecureMunicipioAuthConfigInterface
    {
        $config = $this->createMock(SecureMunicipioAuthConfigInterface::class);
        $config->method('getCookieName')->willReturn('auth');
        $config->method('expires')->willReturn(60);

        return $config;
    }
}
