<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use Municipio\Wallet\WalletPath;

/** Google Wallet settings shared by every card of a site: the certificate directory, the issuer and the service account. */
class GoogleWalletConfig
{
    /** @var array|null The decoded service-account key file, read once per instance. */
    private ?array $serviceAccountKey = null;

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

    /**
     * Resolves a path that is relative to the certificate directory.
     *
     * @param string $relativePath Path relative to the certificate directory.
     * @return string The absolute path of an existing file inside the certificate directory, or an empty string otherwise.
     */
    public function resolvePath(string $relativePath): string
    {
        return WalletPath::resolveWithinDirectory($this->certificateDirectory, $relativePath);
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

    /** @return bool Whether the shared settings are complete and valid: a numeric issuer ID, a service-account key file with a valid email and a usable private key. */
    public function hasConfiguration(): bool
    {
        $privateKey = $this->getServiceAccountPrivateKey();

        return ctype_digit($this->issuerId)
            && $this->getServiceAccountValue('type') === 'service_account'
            && filter_var($this->getServiceAccountEmail(), FILTER_VALIDATE_EMAIL) !== false
            && $privateKey !== ''
            && openssl_pkey_get_private($privateKey) !== false;
    }

    /**
     * Reads a value from the service-account JSON key file.
     *
     * @param string $key Name of the value in the key file.
     * @return string The value, or an empty string when the file or the value is missing.
     */
    private function getServiceAccountValue(string $key): string
    {
        $value = $this->getServiceAccountKey()[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * Reads and decodes the service-account JSON key file once per instance.
     *
     * @return array The decoded key file, or an empty array when the file cannot be read or decoded.
     */
    private function getServiceAccountKey(): array
    {
        if ($this->serviceAccountKey !== null) {
            return $this->serviceAccountKey;
        }

        $path = $this->resolvePath($this->serviceAccountKeyFile);
        $keyFile = is_file($path) && is_readable($path)
            ? json_decode((string) file_get_contents($path), true)
            : null;
        $this->serviceAccountKey = is_array($keyFile) ? $keyFile : [];

        return $this->serviceAccountKey;
    }
}
