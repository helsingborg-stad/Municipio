<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use AcfService\Contracts\GetField;
use Municipio\AppleWallet\ApplePassCardConfig;
use Municipio\AppleWallet\AppleWalletConfig;
use Municipio\GoogleWallet\GoogleWalletCardConfig;
use Municipio\GoogleWallet\GoogleWalletConfig;

/**
 * Reads Kulturkortet Wallet settings.
 *
 * The certificate directory and the Apple WWDR certificate come from constants in wp-config.php. Google Wallet
 * account settings and settings specific to a card come from the Kulturkortet Wallet options page.
 */
class WalletSettings
{
    /**
     * @param GetField $acfService ACF field reader.
     */
    public function __construct(private GetField $acfService) {}

    /** @return AppleWalletConfig Apple Wallet settings shared by all pass cards. */
    public function getAppleWalletConfig(): AppleWalletConfig
    {
        return new AppleWalletConfig(
            certificateDirectory: $this->getConstant('MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY'),
            wwdrCertificateFile: $this->getConstant('MUNICIPIO_WALLET_APPLE_WWDR_CERTIFICATE'),
        );
    }

    /** @return ApplePassCardConfig Apple Wallet settings of the Kulturkortet pass card. */
    public function getApplePassCardConfig(): ApplePassCardConfig
    {
        return new ApplePassCardConfig(
            appleWalletConfig: $this->getAppleWalletConfig(),
            enabled: (bool) $this->acfService->getField('kulturkortet_wallet_apple_enabled', 'option'),
            templateDirectory: $this->getString('kulturkortet_wallet_apple_template_directory'),
            certificateFile: $this->getString('kulturkortet_wallet_apple_certificate'),
            certificatePassword: $this->getRawConstant('MUNICIPIO_WALLET_APPLE_CERTIFICATE_PASSWORD'),
        );
    }

    /** @return GoogleWalletConfig Google Wallet settings shared by all cards. */
    public function getGoogleWalletConfig(): GoogleWalletConfig
    {
        return new GoogleWalletConfig(
            certificateDirectory: $this->getConstant('MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY'),
            issuerId: $this->getString('kulturkortet_wallet_google_issuer_id'),
            serviceAccountKeyFile: $this->getString('kulturkortet_wallet_google_service_account_file'),
        );
    }

    /** @return GoogleWalletCardConfig Google Wallet settings of the Kulturkortet card. */
    public function getGoogleWalletCardConfig(): GoogleWalletCardConfig
    {
        return new GoogleWalletCardConfig(
            googleWalletConfig: $this->getGoogleWalletConfig(),
            enabled: (bool) $this->acfService->getField('kulturkortet_wallet_google_enabled', 'option'),
            templateDirectory: $this->getString('kulturkortet_wallet_google_template_directory'),
            classSuffix: $this->getString('kulturkortet_wallet_google_class_suffix'),
        );
    }

    /**
     * Reads a wp-config.php constant.
     *
     * @param string $name Constant name.
     * @return string The trimmed constant value, or an empty string when it is not defined.
     */
    private function getConstant(string $name): string
    {
        return trim($this->getRawConstant($name));
    }

    /**
     * Reads a wp-config.php constant without trimming it.
     *
     * @param string $name Constant name.
     * @return string The constant value, or an empty string when it is not defined.
     */
    private function getRawConstant(string $name): string
    {
        $value = defined($name) ? constant($name) : null;
        return is_string($value) ? $value : '';
    }

    /**
     * Reads a string option.
     *
     * @param string $fieldName ACF field name.
     * @return string The trimmed option value, or an empty string.
     */
    private function getString(string $fieldName): string
    {
        return trim($this->getRawString($fieldName));
    }

    /**
     * Reads a string option without trimming it.
     *
     * @param string $fieldName ACF field name.
     * @return string The option value, or an empty string.
     */
    private function getRawString(string $fieldName): string
    {
        $value = $this->acfService->getField($fieldName, 'option');
        return is_string($value) ? $value : '';
    }
}
