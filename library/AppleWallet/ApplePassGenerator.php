<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use RuntimeException;

/** Builds signed Apple Wallet .pkpass archives from the pass template and caller-provided placeholders. */
class ApplePassGenerator
{
    /**
     * @param ApplePassCardConfig $config Apple Wallet signing settings.
     * @param ApplePassTemplateLoader $templateLoader Loads the pass template.
     * @param ApplePassArchiveBuilder|null $archiveBuilder Pass archive builder.
     * @param ApplePassDataFactory|null $passDataFactory Creates pass payloads.
     */
    public function __construct(
        private ApplePassCardConfig $config,
        private ApplePassTemplateLoader $templateLoader,
        private ?ApplePassArchiveBuilder $archiveBuilder = null,
        private ?ApplePassDataFactory $passDataFactory = null,
    ) {}

    /**
     * Generates a signed Apple Wallet pass.
     *
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder.
     * @return string The complete .pkpass archive.
     * @throws RuntimeException When configuration or pass generation fails.
     */
    public function generate(array $placeholders): string
    {
        if (!$this->config->hasConfiguration()) {
            throw new RuntimeException('Apple Wallet is not fully configured.');
        }

        $workingDirectory = sys_get_temp_dir() . '/apple-wallet-pass-' . bin2hex(random_bytes(16));
        if (!mkdir($workingDirectory, 0o700)) {
            throw new RuntimeException('Unable to create a temporary Apple Wallet pass directory.');
        }

        try {
            $images = $this->templateLoader->loadImages();

            $archiveBuilder = $this->archiveBuilder ?? new ApplePassArchiveBuilder(new ApplePassSigner($this->config));
            $passDataFactory = $this->passDataFactory ?? new ApplePassDataFactory($this->templateLoader);
            $passData = $passDataFactory->create($placeholders);
            return $archiveBuilder->build($passData, $images, $workingDirectory);
        } finally {
            $this->removeWorkingDirectory($workingDirectory);
        }
    }

    /**
     * Removes the files of a temporary working directory, and then the directory itself.
     *
     * @param string $directory Private temporary directory.
     * @return void
     */
    private function removeWorkingDirectory(string $directory): void
    {
        // scandir() instead of glob(): glob() treats brackets and wildcards in the directory path as pattern syntax.
        $names = scandir($directory);
        foreach (is_array($names) ? $names : [] as $name) {
            $path = $directory . '/' . $name;
            if (is_file($path)) {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
