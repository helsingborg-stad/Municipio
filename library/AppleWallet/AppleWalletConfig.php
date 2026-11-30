<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

/** Apple Wallet settings shared by every pass card of a site: the certificate directory and the WWDR certificate. */
readonly class AppleWalletConfig
{
    /**
     * @param string $certificateDirectory Base directory that all Apple Wallet paths are relative to.
     * @param string $wwdrCertificateFile Path of the Apple WWDR certificate in PEM format, relative to the certificate directory.
     */
    public function __construct(
        private string $certificateDirectory,
        private string $wwdrCertificateFile,
    ) {}

    /** @return string The base directory that all Apple Wallet paths are relative to. */
    public function getCertificateDirectory(): string
    {
        return $this->certificateDirectory;
    }

    /**
     * Resolves a path that is relative to the certificate directory.
     *
     * @param string $relativePath Path relative to the certificate directory.
     * @return string The absolute path, or an empty string when the relative path or the directory is empty.
     */
    public function resolvePath(string $relativePath): string
    {
        if ($this->certificateDirectory === '' || $relativePath === '') {
            return '';
        }

        return rtrim($this->certificateDirectory, '/') . '/' . ltrim($relativePath, '/');
    }

    /** @return string The local path to the Apple WWDR certificate. */
    public function getWwdrCertificatePath(): string
    {
        return $this->resolvePath($this->wwdrCertificateFile);
    }

    /** @return bool Whether the shared settings and the required PHP extensions are available. */
    public function hasConfiguration(): bool
    {
        return class_exists(\ZipArchive::class)
            && function_exists('openssl_pkcs12_read')
            && function_exists('openssl_pkcs7_sign')
            && is_dir($this->certificateDirectory)
            && is_readable($this->getWwdrCertificatePath());
    }
}
