<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\AppleWallet\ApplePassDataStore;
use Municipio\AppleWallet\ApplePassCardConfig;
use Municipio\GoogleWallet\GoogleWalletCardConfig;
use Municipio\GoogleWallet\GoogleWalletLinkFactory;
use Municipio\GoogleWallet\GoogleWalletObjectFactory;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

/** Tests Wallet-button model creation. */
class WalletButtonDataFactoryTest extends TestCase
{
    /** Verifies that the Apple link asks for a pass on click and that no pass is created while the page is built. */
    public function testReturnsAppleLinkThatRequestsPassOnClick(): void
    {
        $appleWalletService = $this->createMock(WalletService::class);
        $appleWalletService->method('isApplePassAvailable')->willReturn(true);
        $appleWalletService->expects(static::never())->method('createApplePassUrl');
        $googleWalletLinkFactory = $this->createMock(TicketGoogleWalletLinkFactory::class);
        $googleWalletLinkFactory->method('createLink')->willReturn('https://pay.google.com/gp/v/save/token');
        $navigation = $this->createMock(MunicipioAuthNavigationInterface::class);
        $navigation->expects(static::once())->method('getModifiedHomeUrl')
            ->with([WalletService::APPLE_PASS_EXPIRED_QUERY_VAR, WalletService::APPLE_PASS_FAILED_QUERY_VAR], [WalletService::APPLE_PASS_CREATE_QUERY_VAR => '1'])
            ->willReturn('https://example.test/ticket/?kulturkortet_apple_pass_create=1');

        $wallet = (new WalletButtonDataFactory($appleWalletService, $googleWalletLinkFactory))->create(
            ['barcode' => 'ticket-barcode'],
            $navigation,
        );

        static::assertSame([
            'apple' => 'https://example.test/ticket/?kulturkortet_apple_pass_create=1',
            'google' => 'https://pay.google.com/gp/v/save/token',
        ], $wallet);
    }

    /** Verifies that no Wallet button is offered when neither provider has its settings, so the UI hides both. */
    public function testReturnsNoWalletLinksWhenNeitherProviderIsConfigured(): void
    {
        $appleConfig = $this->createMock(ApplePassCardConfig::class);
        $appleConfig->method('hasConfiguration')->willReturn(false);
        $googleConfig = $this->createMock(GoogleWalletCardConfig::class);
        $googleConfig->method('hasConfiguration')->willReturn(false);
        $appleWalletService = new WalletService($appleConfig, new ApplePassDataStore(new FakeWpService(), WalletService::APPLE_PASS_TRANSIENT_PREFIX));
        $googleWalletLinkFactory = new TicketGoogleWalletLinkFactory(
            new GoogleWalletLinkFactory($googleConfig, new GoogleWalletObjectFactory('/missing/templates')),
            new GoogleWalletPlaceholderFactory(),
        );

        $wallet = (new WalletButtonDataFactory($appleWalletService, $googleWalletLinkFactory))->create(
            ['id' => 'ticket-1', 'barcode' => 'ticket-barcode', 'validUntil' => '2030-12-31'],
            $this->createMock(MunicipioAuthNavigationInterface::class),
        );

        static::assertSame([], $wallet);
    }
}
