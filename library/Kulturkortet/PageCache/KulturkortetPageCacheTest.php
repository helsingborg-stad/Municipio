<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\PageCache;

use Municipio\Kulturkortet\MunicipioAuth\controller\secure\CookieStrategyInterface;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\SecureMunicipioAuthConfigInterface;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class KulturkortetPageCacheTest extends TestCase
{
    #[TestDox('the view for a visitor who is not logged in may be cached')]
    public function testAnonymousViewIsCacheable(): void
    {
        $wpService = $this->createWpService();

        $this->createPageCache($wpService, null)->apply($this->createNavigation([]));

        static::assertArrayNotHasKey('doAction', $wpService->methodCalls);
        static::assertArrayNotHasKey('nocacheHeaders', $wpService->methodCalls);
    }

    /** @param array<string, string> $query */
    #[TestDox('personal views are not cached')]
    #[DataProvider('personalCases')]
    public function testPersonalViewIsNotCached(array $query, ?string $loginCookie): void
    {
        $wpService = $this->createWpService();

        $this->createPageCache($wpService, $loginCookie)->apply($this->createNavigation($query));

        static::assertSame([['litespeed_control_set_nocache', KulturkortetPageCache::NO_CACHE_REASON]], $wpService->methodCalls['doAction']);
        static::assertCount(1, $wpService->methodCalls['nocacheHeaders']);
    }

    public static function personalCases(): array
    {
        return [
            'logged in' => [[], 'jwt'],
            'returning from Visma' => [['ts_session_id' => 'session'], null],
            'login click' => [['action' => 'login'], null],
            'logout' => [['action' => 'logout'], null],
        ];
    }

    #[TestDox('logged-in visitors get their own cache group on every page')]
    public function testVariesOnLogin(): void
    {
        $wpService = $this->createWpService();
        $pageCache = $this->createPageCache($wpService, 'jwt');

        $pageCache->addHooks();

        static::assertSame([['litespeed_vary', [$pageCache, 'addVary']]], $wpService->methodCalls['addFilter']);
        static::assertSame(['role' => 'x', 'kulturkortet' => 1], $pageCache->addVary(['role' => 'x']));
        static::assertSame(['role' => 'x'], $this->createPageCache($wpService, null)->addVary(['role' => 'x']));
        static::assertSame([], $this->createPageCache($wpService, null)->addVary(null));
    }

    #[TestDox('rendering a block does not add hooks')]
    public function testApplyAddsNoHooks(): void
    {
        $wpService = $this->createWpService();

        $this->createPageCache($wpService, null)->apply($this->createNavigation(['action' => 'login']));

        static::assertArrayNotHasKey('addFilter', $wpService->methodCalls);
    }

    private function createWpService(): FakeWpService
    {
        return new FakeWpService(['addFilter' => true, 'doAction' => null, 'nocacheHeaders' => null]);
    }

    private function createPageCache(FakeWpService $wpService, ?string $loginCookie): KulturkortetPageCache
    {
        $cookieStrategy = $this->createMock(CookieStrategyInterface::class);
        $cookieStrategy->method('getCookie')->willReturn($loginCookie);

        return new KulturkortetPageCache($wpService, $cookieStrategy, $this->createMock(SecureMunicipioAuthConfigInterface::class));
    }

    /** @param array<string, string> $query */
    private function createNavigation(array $query): MunicipioAuthNavigationInterface
    {
        $navigation = $this->createMock(MunicipioAuthNavigationInterface::class);
        $navigation->method('getQueryParameter')->willReturnCallback(static fn(string $name): ?string => $query[$name] ?? null);

        return $navigation;
    }
}
