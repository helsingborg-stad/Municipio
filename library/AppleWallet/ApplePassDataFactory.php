<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\Wallet\WalletTemplate;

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
        return WalletTemplate::replacePlaceholders($this->templateLoader->loadPassDefinition(), $placeholders);
    }
}
