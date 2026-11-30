<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

/** Google Wallet settings shared by every card of a site: the certificate directory, the issuer and the service account. */
readonly class GoogleWalletConfig
{
    /**
     * @param string $certificateDirectory Base directory that all Google Wallet paths are relative to.
     * @param string $issuerId Google Wallet issuer ID, digits only.
     * @param string $serviceAccountKeyFile Path of the service account's JSON key file, relative to the certificate directory.
     */
    public function __construct(
        private string $certificateDirectory,
        private string $issuerId,
        private string $serviceAccountKeyFile,
    ) {}

    /** @return string The base directory that all Google Wallet paths are relative to. */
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

    /** @return string The Google Wallet issuer ID. */
    public function getIssuerId(): string
    {
        return $this->issuerId;
    }

    /** @return string The service-account email used to sign Google Wallet JWTs, or an empty string when the key file cannot be read. */
    public function getServiceAccountEmail(): string
    {
        return $this->getServiceAccountValue('client_email');
    }

    /** @return string The service-account private key in PEM format, or an empty string when the key file cannot be read. */
    public function getServiceAccountPrivateKey(): string
    {
        return $this->getServiceAccountValue('private_key');
    }

    /** @return bool Whether the shared settings are complete and valid. */
    public function hasConfiguration(): bool
    {
        return ctype_digit($this->issuerId)
            && filter_var($this->getServiceAccountEmail(), FILTER_VALIDATE_EMAIL) !== false
            && str_contains($this->getServiceAccountPrivateKey(), 'PRIVATE KEY');
    }

    /**
     * Reads a value from the service-account JSON key file.
     *
     * @param string $key Name of the value in the key file.
     * @return string The value, or an empty string when the file or the value is missing.
     */
    private function getServiceAccountValue(string $key): string
    {
        $path = $this->resolvePath($this->serviceAccountKeyFile);
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }

        $keyFile = json_decode((string) file_get_contents($path), true);
        $value = is_array($keyFile) ? ($keyFile[$key] ?? null) : null;

        return is_string($value) ? $value : '';
    }
}
