<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use RuntimeException;

/** Loads Google Wallet generic object templates and fills their placeholders. */
class GoogleWalletObjectFactory
{
    /** @var string Name of the template file inside the template directory. */
    private const TEMPLATE_FILE = 'generic-object.json';

    /**
     * @param string $templateDirectory Directory containing the generic object template.
     */
    public function __construct(private string $templateDirectory) {}

    /**
     * Creates the generic object fields by filling the template placeholders.
     *
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder, e.g. "{{name}}".
     * @return array Generic object fields, such as cardTitle, header and barcode.
     * @throws RuntimeException When the template is missing or invalid.
     */
    public function create(array $placeholders): array
    {
        $path = $this->templateDirectory . '/' . self::TEMPLATE_FILE;
        $contents = is_file($path) ? file_get_contents($path) : false;
        $template = is_string($contents) ? json_decode($contents, true) : null;
        if (!is_array($template)) {
            throw new RuntimeException('The Google Wallet object template is missing or not valid JSON.');
        }

        return $this->replacePlaceholders($template, $placeholders);
    }

    /**
     * Replaces placeholders in every string value of a decoded template, leaving keys untouched.
     *
     * @param array $data Decoded template data.
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder.
     * @return array Data with placeholders replaced.
     */
    private function replacePlaceholders(array $data, array $placeholders): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->replacePlaceholders($value, $placeholders);
            } elseif (is_string($value)) {
                $data[$key] = strtr($value, $placeholders);
            }
        }

        return $data;
    }
}
