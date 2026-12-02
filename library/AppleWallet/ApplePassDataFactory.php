<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

/** Builds Apple Wallet pass data from the pass template and caller-provided placeholders. */
class ApplePassDataFactory
{
    /**
     * @param ApplePassTemplateLoader $templateLoader Loads the pass template.
     */
    public function __construct(private ApplePassTemplateLoader $templateLoader) {}

    /**
     * Creates pass data by filling the template placeholders.
     *
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder, e.g. "{{name}}".
     * @return array Pass data.
     * @throws \RuntimeException When the pass template cannot be loaded.
     */
    public function create(array $placeholders): array
    {
        return $this->replacePlaceholders($this->templateLoader->loadPassDefinition(), $placeholders);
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
