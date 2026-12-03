<?php

declare(strict_types=1);

namespace Municipio\Wallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;

/** Tests that wallet file paths are resolved only inside their configured directory. */
class WalletPathTest extends TestCase
{
    private string $directory;
    private string $outsideDirectory;

    /** Creates a base directory with one file, and a sibling directory with a file outside the base directory. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = WalletTestFiles::createTemporaryDirectory('wallet-path');
        $this->outsideDirectory = WalletTestFiles::createTemporaryDirectory('wallet-path-outside');
        file_put_contents($this->directory . '/inside.pem', 'inside');
        file_put_contents($this->outsideDirectory . '/outside.pem', 'outside');
    }

    /** Removes the temporary directories. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->directory);
        WalletTestFiles::removeDirectory($this->outsideDirectory);
        parent::tearDown();
    }

    /** Verifies that an existing file inside the directory is resolved to its absolute path. */
    public function testResolvesExistingFileInsideDirectory(): void
    {
        static::assertSame($this->directory . '/inside.pem', WalletPath::resolveWithinDirectory($this->directory, 'inside.pem'));
    }

    /** Verifies that a leading slash is treated as relative to the directory, not as an absolute path. */
    public function testTreatsLeadingSlashAsRelativeToDirectory(): void
    {
        static::assertSame($this->directory . '/inside.pem', WalletPath::resolveWithinDirectory($this->directory, '/inside.pem'));
    }

    /** Verifies that paths with parent directory segments are rejected, even when they point to an existing file outside the directory. */
    public function testRejectsParentDirectorySegments(): void
    {
        $relativePath = '../' . basename($this->outsideDirectory) . '/outside.pem';

        static::assertSame('', WalletPath::resolveWithinDirectory($this->directory, $relativePath));
    }

    /** Verifies that a symbolic link inside the directory cannot point to a file outside it. */
    public function testRejectsSymbolicLinkThatPointsOutsideDirectory(): void
    {
        symlink($this->outsideDirectory . '/outside.pem', $this->directory . '/link.pem');

        static::assertSame('', WalletPath::resolveWithinDirectory($this->directory, 'link.pem'));
    }

    /** Verifies that a symbolic link inside the directory that points to another file inside it is accepted. */
    public function testAcceptsSymbolicLinkThatPointsInsideDirectory(): void
    {
        symlink($this->directory . '/inside.pem', $this->directory . '/link.pem');

        static::assertSame($this->directory . '/inside.pem', WalletPath::resolveWithinDirectory($this->directory, 'link.pem'));
    }

    /** Verifies that a path that does not exist resolves to an empty string. */
    public function testResolvesNothingForMissingFile(): void
    {
        static::assertSame('', WalletPath::resolveWithinDirectory($this->directory, 'missing.pem'));
    }

    /** Verifies that a path with a null byte is rejected instead of raising an error. */
    public function testRejectsPathWithNullByte(): void
    {
        static::assertSame('', WalletPath::resolveWithinDirectory($this->directory, "inside.pem\0"));
    }

    /** Verifies that nothing is resolved without a directory or a relative path. */
    public function testResolvesNothingWithoutDirectoryOrRelativePath(): void
    {
        static::assertSame('', WalletPath::resolveWithinDirectory('', 'inside.pem'));
        static::assertSame('', WalletPath::resolveWithinDirectory($this->directory, ''));
        static::assertSame('', WalletPath::resolveWithinDirectory('/missing/directory', 'inside.pem'));
    }
}
