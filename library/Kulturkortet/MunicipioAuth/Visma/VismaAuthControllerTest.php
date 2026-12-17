<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\Visma;

use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigation;
use Municipio\Kulturkortet\MunicipioAuth\views\MunicipioAuthViewFactoryInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class VismaAuthControllerTest extends TestCase
{
    #[TestDox('getLoginUrl returns a local link that starts the login, without calling Visma')]
    public function testGetLoginUrlReturnsLocalLink(): void
    {
        $api = $this->createMock(VismaApi::class);
        $api->expects($this->never())->method('remoteApiLogin');

        $controller = new VismaAuthController($api);

        static::assertSame('http://home.url/?action=login', $controller->getLoginUrl($this->createNavigation()));
    }

    #[TestDox('renders anonymous view with the local login link when there is no session')]
    public function testRenderWhenNoSessionShowsLocalLoginLink(): void
    {
        $navigation = $this->createNavigation();

        $api = $this->createMock(VismaApi::class);
        $api->method('shouldRemoteGetApiSession')->willReturn(false);
        $api->expects($this->never())->method('remoteApiLogin');

        $viewFactory = $this->createMock(MunicipioAuthViewFactoryInterface::class);
        $viewFactory->expects($this->once())->method('whenAnonymous')->with('http://home.url/?action=login', $navigation)->willReturn('anonymous view');

        $controller = new VismaAuthController($api);
        static::assertSame('anonymous view', $controller->render($viewFactory, $navigation));
    }

    #[TestDox('a click on the login link creates the Visma session and redirects to Visma')]
    public function testRenderLoginActionRedirectsToVisma(): void
    {
        $navigation = $this->createNavigation(['action' => 'login']);
        $navigation->expects($this->once())->method('redirect')->with('http://redirect.url');

        $api = $this->createMock(VismaApi::class);
        $api->expects($this->once())->method('remoteApiLogin')->with($navigation)->willReturn('http://redirect.url');

        $viewFactory = $this->createMock(MunicipioAuthViewFactoryInterface::class);
        $viewFactory->expects($this->never())->method('whenAnonymous');

        $controller = new VismaAuthController($api);
        static::assertSame('', $controller->render($viewFactory, $navigation));
    }

    #[TestDox('renders authenticated view when can get session and remote API get session returns session')]
    public function testRenderWhenCanGetSessionAndRemoteApiGetSessionReturnsSession(): void
    {
        // Our expected user to be passed to view
        $expedtedUser = new VismaAuthorizedUser(['username' => '197001011234']);

        // Fake navigation api
        $navigation = $this->createMock(MunicipioAuthNavigation::class);
        $navigation->method('getHomeUrl')->willReturn('http://home.url');

        // Fake API
        $api = $this->createMock(VismaApi::class);
        $api->method('shouldRemoteGetApiSession')->willReturn(true);
        $api->method('remoteApiGetSession')->willReturn(['username' => '197001011234']);

        // Ensure our expected user is returned
        $userFactory = $this->createMock(VismaAuthorizedUserFactoryInterface::class);
        $userFactory->method('createAuthorizedUser')->with(['username' => '197001011234'])->willReturn($expedtedUser);

        // We expect the authenticated view to be rendered with the expected user
        $viewFactory = $this->createMock(MunicipioAuthViewFactoryInterface::class);
        $viewFactory->expects($this->once())->method('whenAuthenticated')->with($expedtedUser, $navigation)->willReturn('authenticated view');

        $controller = new VismaAuthController($api);
        $result = $controller->render($viewFactory, $navigation);
        static::assertSame('authenticated view', $result);
    }

    #[TestDox('renders error view with the login link when the Visma login fails')]
    public function testRenderLoginActionShowsErrorWhenVismaFails(): void
    {
        $navigation = $this->createNavigation(['action' => 'login']);
        $navigation->expects($this->never())->method('redirect');

        $api = $this->createMock(VismaApi::class);
        $api->method('remoteApiLogin')->willThrowException(new \Exception('Login error'));

        $viewFactory = $this->createMock(MunicipioAuthViewFactoryInterface::class);
        $viewFactory->expects($this->once())->method('whenError')->with('Login error', $navigation, 'http://home.url/?action=login')->willReturn('error view');

        $controller = new VismaAuthController($api);
        static::assertSame('error view', $controller->render($viewFactory, $navigation));
    }

    /** @param array<string, string> $query */
    private function createNavigation(array $query = []): MunicipioAuthNavigation&\PHPUnit\Framework\MockObject\MockObject
    {
        $navigation = $this->createMock(MunicipioAuthNavigation::class);
        $navigation->method('getHomeUrl')->willReturn('http://home.url');
        $navigation->method('getQueryParameter')->willReturnCallback(static fn(string $name): ?string => $query[$name] ?? null);
        $navigation
            ->method('getModifiedHomeUrl')
            ->willReturnCallback(
                static fn(array $removeQueryArgs = [], array $addQueryArgs = []): string => 'http://home.url/' . ($addQueryArgs ? '?' . http_build_query($addQueryArgs) : ''),
            );

        return $navigation;
    }
}
