<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use Municipio\Kulturkortet\MunicipioAuth\user\MunicipioAuthenticatedUser;
use Municipio\Kulturkortet\Vitec\VitecServiceInterface;
use PHPUnit\Framework\TestCase;

/** Tests that the Apple pass URL is only created for an authenticated user with an active ticket. */
class ApplePassCreateViewFactoryTest extends TestCase
{
    /** Verifies that the pass URL is created for the user's active ticket. */
    public function testCreatesPassUrlForAuthenticatedUserWithTicket(): void
    {
        $ticket = ['barcode' => 'ticket-barcode', 'validUntil' => '2030-12-31'];
        $vitecService = $this->createMock(VitecServiceInterface::class);
        $vitecService->method('tryGetTicket')->with('19800101-0000')->willReturn($ticket);
        $walletService = $this->createMock(WalletService::class);
        $walletService->expects(static::once())->method('createApplePassUrl')
            ->with($ticket, static::anything())
            ->willReturn('https://example.test/ticket/?kulturkortet_apple_pass=token');
        $navigation = $this->createMock(MunicipioAuthNavigationInterface::class);

        $viewFactory = new ApplePassCreateViewFactory($vitecService, $walletService);
        $viewFactory->whenAuthenticated(new MunicipioAuthenticatedUser(null, '19800101-0000', 'Test User', 'Test', 'User'), $navigation);

        static::assertSame('https://example.test/ticket/?kulturkortet_apple_pass=token', $viewFactory->getApplePassUrl());
    }

    /** Verifies that no pass is created for an anonymous visitor. */
    public function testDoesNotCreatePassUrlForAnonymousVisitor(): void
    {
        $walletService = $this->createMock(WalletService::class);
        $walletService->expects(static::never())->method('createApplePassUrl');
        $navigation = $this->createMock(MunicipioAuthNavigationInterface::class);

        $viewFactory = new ApplePassCreateViewFactory($this->createMock(VitecServiceInterface::class), $walletService);
        $viewFactory->whenAnonymous('https://example.test/login', $navigation);

        static::assertNull($viewFactory->getApplePassUrl());
    }
}
