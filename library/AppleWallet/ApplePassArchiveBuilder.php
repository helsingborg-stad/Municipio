<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use RuntimeException;
use ZipArchive;

/** Packages Apple pass payloads, manifest, and signature into a .pkpass archive. */
class ApplePassArchiveBuilder
{
    /** @var string[] Files the builder generates itself, so pass images cannot replace them. */
    private const GENERATED_FILE_NAMES = ['manifest.json', 'signature'];

    /** @var string Pass file names are plain names in the archive root, such as "icon@2x.png". */
    private const FILE_NAME_PATTERN = '/^[A-Za-z][A-Za-z0-9._@-]*$/D';

    /**
     * @param ApplePassSigner $signer Detached manifest signer.
     */
    public function __construct(private ApplePassSigner $signer) {}

    /**
     * Builds a signed pass archive.
     *
     * Only the manifest is written to the working directory, because the signer needs it as a file. The pass data and images stay in memory.
     *
     * @param array $pass Pass JSON data.
     * @param array<string, string> $images Image bytes keyed by file name, e.g. "icon@2x.png".
     * @param string $workingDirectory Private temporary directory.
     * @return string The complete .pkpass archive.
     * @throws RuntimeException When a file name is invalid or archive creation fails.
     */
    public function build(array $pass, array $images, string $workingDirectory): string
    {
        $files = ['pass.json' => json_encode($pass, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
        foreach ($images as $name => $contents) {
            $this->assertFileName($name, $files);
            $files[$name] = $contents;
        }

        $manifest = json_encode(array_map(sha1(...), $files), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $manifestPath = $workingDirectory . '/manifest.json';
        $this->writeFile($manifestPath, $manifest);

        return $this->createArchive($workingDirectory, [
            ...$files,
            'manifest.json' => $manifest,
            'signature' => $this->signer->sign($manifestPath, $workingDirectory),
        ]);
    }

    /**
     * Throws when a pass file name is not a plain file name or would replace a file the builder generates.
     *
     * @param string $name File name.
     * @param array<string, string> $files Files already added to the archive.
     * @return void
     * @throws RuntimeException When the file name is invalid or already used.
     */
    private function assertFileName(string $name, array $files): void
    {
        if (
            preg_match(self::FILE_NAME_PATTERN, $name) !== 1
            || isset($files[$name])
            || in_array($name, self::GENERATED_FILE_NAMES, true)
        ) {
            throw new RuntimeException('Invalid Apple Wallet pass file name.');
        }
    }

    /**
     * Adds the files to a ZIP archive and returns its bytes.
     *
     * @param string $workingDirectory Private temporary directory.
     * @param array<string, string> $files File contents keyed by the name the file gets in the archive.
     * @return string The .pkpass archive bytes.
     * @throws RuntimeException When the archive cannot be written.
     */
    private function createArchive(string $workingDirectory, array $files): string
    {
        $archivePath = $workingDirectory . '/pass.pkpass';
        $archive = new ZipArchive();

        if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the Apple Wallet pass archive.');
        }

        foreach ($files as $name => $contents) {
            if (!$archive->addFromString($name, $contents)) {
                $archive->close();
                throw new RuntimeException('Unable to add a file to the Apple Wallet pass archive.');
            }
        }

        // The archive is only complete when close() succeeds, so its result must be checked.
        if (!$archive->close()) {
            throw new RuntimeException('Unable to write the Apple Wallet pass archive.');
        }

        $archiveContents = file_get_contents($archivePath);
        if (!is_string($archiveContents)) {
            throw new RuntimeException('Unable to read the generated Apple Wallet pass archive.');
        }

        return $archiveContents;
    }

    /**
     * Writes a generated file or throws when the write fails.
     *
     * @param string $path File path.
     * @param string $contents File contents.
     * @return void
     * @throws RuntimeException When the file cannot be written.
     */
    private function writeFile(string $path, string $contents): void
    {
        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Unable to write an Apple Wallet pass file.');
        }
    }
}
