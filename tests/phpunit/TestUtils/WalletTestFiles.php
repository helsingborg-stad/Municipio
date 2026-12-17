<?php

declare(strict_types=1);

namespace Municipio\TestUtils;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/** Creates key material, directories and archive readers for wallet tests, so that no test depends on files outside the repository. */
final class WalletTestFiles
{
    /**
     * Creates a self-signed signing identity in memory.
     *
     * @param string $password Password that protects the PKCS#12 bundle.
     * @return array{privateKey: string, certificate: string, p12: string} The private key and the certificate in PEM format, and the PKCS#12 bundle.
     * @throws RuntimeException When OpenSSL cannot create the identity.
     */
    public static function createSigningIdentity(string $password): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $csr = $key === false ? false : openssl_csr_new(['commonName' => 'Municipio wallet test'], $key, ['digest_alg' => 'sha256']);
        $certificate = $csr === false ? false : openssl_csr_sign($csr, null, $key, 1, ['digest_alg' => 'sha256']);
        if ($key === false || $certificate === false) {
            throw new RuntimeException('Unable to create a test signing identity.');
        }

        openssl_pkcs12_export($certificate, $p12, $key, $password);
        openssl_x509_export($certificate, $certificatePem);
        openssl_pkey_export($key, $privateKeyPem);

        return ['privateKey' => $privateKeyPem, 'certificate' => $certificatePem, 'p12' => $p12];
    }

    /**
     * Creates an empty temporary directory that only the current user can access.
     *
     * @param string $prefix Name prefix of the directory.
     * @return string Absolute path of the directory, resolved through symbolic links.
     */
    public static function createTemporaryDirectory(string $prefix): string
    {
        $directory = sys_get_temp_dir() . '/' . $prefix . '-' . bin2hex(random_bytes(8));
        mkdir($directory, 0o700);

        return (string) realpath($directory);
    }

    /**
     * Removes a directory and everything in it. Symbolic links are removed, not followed.
     *
     * @param string $directory Directory to remove.
     * @return void
     */
    public static function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($entries as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }

        rmdir($directory);
    }

    /**
     * Reads every entry of a ZIP archive held in memory.
     *
     * @param string $archive The archive bytes.
     * @return array<string, string> Entry contents keyed by entry name, sorted by name.
     * @throws RuntimeException When the archive cannot be opened.
     */
    public static function readZipEntries(string $archive): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'wallet-test-');
        file_put_contents($path, $archive);

        $zip = new ZipArchive();
        $opened = $zip->open($path);
        $entries = [];
        if ($opened === true) {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entries[(string) $zip->getNameIndex($index)] = (string) $zip->getFromIndex($index);
            }
            $zip->close();
        }
        unlink($path);

        if ($opened !== true) {
            throw new RuntimeException('Unable to open the test archive.');
        }

        ksort($entries);

        return $entries;
    }
}
