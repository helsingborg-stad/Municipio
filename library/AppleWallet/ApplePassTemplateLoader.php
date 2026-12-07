<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use RuntimeException;

/** Loads Apple Wallet pass templates (pass.json and images). */
class ApplePassTemplateLoader
{
    /** @var string Directory containing the pass.json and the images. */
    private string $templateDirectory;

    /**
     * @param string $templateDirectory Directory containing the pass template.
     */
    public function __construct(string $templateDirectory)
    {
        $this->templateDirectory = $templateDirectory;
    }

    /**
     * Reads and decodes the pass.json definition.
     *
     * @return array The decoded pass definition, including placeholders.
     * @throws RuntimeException When pass.json is missing or invalid.
     */
    public function loadPassDefinition(): array
    {
        $contents = $this->readFile($this->templateDirectory . '/pass.json');
        $definition = json_decode($contents, true);
        if (!is_array($definition)) {
            throw new RuntimeException('The Apple Wallet pass template is not valid JSON.');
        }

        return $definition;
    }

    /**
     * Reads every PNG image in the template directory.
     *
     * @return array<string, string> Image file contents keyed by file name.
     * @throws RuntimeException When the template directory has no images.
     */
    public function loadImages(): array
    {
        // scandir() instead of glob(): glob() treats brackets and wildcards in the directory path as pattern syntax.
        $names = is_dir($this->templateDirectory) ? scandir($this->templateDirectory) : false;

        $images = [];
        foreach (is_array($names) ? $names : [] as $name) {
            $path = $this->templateDirectory . '/' . $name;
            if (str_ends_with($name, '.png') && is_file($path)) {
                $images[$name] = $this->readFile($path);
            }
        }

        if ($images === []) {
            throw new RuntimeException('The Apple Wallet pass template has no images.');
        }

        return $images;
    }

    /**
     * Reads a template file or throws when it cannot be read.
     *
     * @param string $path Absolute file path.
     * @return string File contents.
     * @throws RuntimeException When the file cannot be read.
     */
    private function readFile(string $path): string
    {
        $contents = is_file($path) ? file_get_contents($path) : false;
        if (!is_string($contents) || $contents === '') {
            throw new RuntimeException('Unable to read an Apple Wallet pass template file.');
        }

        return $contents;
    }
}
