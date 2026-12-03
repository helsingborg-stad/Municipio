<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests the detached PKCS#7 signature of Apple Wallet manifests. */
class ApplePassSignerTest extends TestCase
{
    private const PASSWORD = 'secret';

    private string $certificateDirectory;
    private string $workingDirectory;
    private string $manifestPath;

    /** Creates a certificate directory with a PKCS#12 identity and its WWDR certificate, and a manifest to sign. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = WalletTestFiles::createTemporaryDirectory('apple-signer-certificates');
        $this->workingDirectory = WalletTestFiles::createTemporaryDirectory('apple-signer-working');
        $identity = WalletTestFiles::createSigningIdentity(self::PASSWORD);
        file_put_contents($this->certificateDirectory . '/signing.p12', $identity['p12']);
        file_put_contents($this->certificateDirectory . '/wwdr.pem', $identity['certificate']);

        $this->manifestPath = $this->workingDirectory . '/manifest.json';
        file_put_contents($this->manifestPath, '{"pass.json":"hash"}');
    }

    /** Removes the temporary directories. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->certificateDirectory);
        WalletTestFiles::removeDirectory($this->workingDirectory);
        parent::tearDown();
    }

    /** Verifies that the signature is DER-encoded and is the body of the signed S/MIME message that OpenSSL verifies against the manifest. */
    public function testReturnsDerSignatureFromVerifiableSignedMessage(): void
    {
        $signature = $this->createSigner()->sign($this->manifestPath, $this->workingDirectory);

        static::assertNotSame('', $signature);
        static::assertSame("\x30", $signature[0], 'A DER-encoded PKCS#7 signature starts with a SEQUENCE tag.');

        $signedPath = $this->workingDirectory . '/signed-manifest';
        $smime = (string) file_get_contents($signedPath);
        static::assertStringContainsString('{"pass.json":"hash"}', $smime, 'The detached message carries the manifest it signs.');
        static::assertStringContainsString(base64_encode($signature), preg_replace('/\s+/', '', $smime));
        static::assertTrue(openssl_pkcs7_verify($signedPath, 0, null, [$this->certificateDirectory . '/wwdr.pem']));
    }

    /** Verifies that a certificate that cannot be decrypted with the configured password is rejected. */
    public function testThrowsWhenCertificatePasswordIsWrong(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to read the Apple Wallet signing certificate.');

        $this->createSigner(password: 'wrong')->sign($this->manifestPath, $this->workingDirectory);
    }

    /** Verifies that a missing certificate file is rejected. */
    public function testThrowsWhenCertificateIsMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to read the Apple Wallet signing certificate.');

        $this->createSigner(certificateFile: 'missing.p12')->sign($this->manifestPath, $this->workingDirectory);
    }

    /**
     * @param string $password Password of the certificate.
     * @param string $certificateFile Certificate file relative to the certificate directory.
     * @return ApplePassSigner A signer that uses the temporary certificate directory.
     */
    private function createSigner(string $password = self::PASSWORD, string $certificateFile = 'signing.p12'): ApplePassSigner
    {
        $shared = new AppleWalletConfig($this->certificateDirectory, 'wwdr.pem');

        return new ApplePassSigner(new ApplePassCardConfig($shared, true, 'templates', $certificateFile, $password));
    }
}
