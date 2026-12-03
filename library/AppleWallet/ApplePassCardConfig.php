<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use SensitiveParameter;

/** Apple Wallet settings of one pass card: its templates and its signing certificate. */
readonly class ApplePassCardConfig
{
    /**
     * @param AppleWalletConfig $appleWalletConfig Settings shared by all pass cards.
     * @param bool $enabled Whether this pass card is enabled.
     * @param string $templateDirectory Directory containing the pass.json and images, relative to the certificate directory.
     * @param string $certificateFile Path of the card's .p12 signing certificate, relative to the certificate directory.
     * @param string $certificatePassword Password for the signing certificate, or an empty string when it has none.
     */
    public function __construct(
        private AppleWalletConfig $appleWalletConfig,
        private bool $enabled,
        private string $templateDirectory,
        private string $certificateFile,
        #[SensitiveParameter] private string $certificatePassword,
    ) {}

    /** @return string The absolute path of the directory containing the card's pass templates. */
    public function getTemplateDirectory(): string
    {
        return $this->appleWalletConfig->resolvePath($this->templateDirectory);
    }

    /** @return string The absolute path of the card's signing certificate. */
    public function getCertificatePath(): string
    {
        return $this->appleWalletConfig->resolvePath($this->certificateFile);
    }

    /** @return string The password for the card's signing certificate. */
    public function getCertificatePassword(): string
    {
        return $this->certificatePassword;
    }

    /** @return string The absolute path of the Apple WWDR certificate, from the shared settings. */
    public function getWwdrCertificatePath(): string
    {
        return $this->appleWalletConfig->getWwdrCertificatePath();
    }

    /** @return bool Whether the card is enabled and all required settings are available. */
    public function hasConfiguration(): bool
    {
        $templateDirectory = $this->getTemplateDirectory();
        $passJson = $templateDirectory . '/pass.json';

        return $this->enabled
            && $this->appleWalletConfig->hasConfiguration()
            && is_dir($templateDirectory)
            && is_file($passJson)
            && is_readable($passJson)
            && is_readable($this->getCertificatePath());
    }
}
