<?php

declare(strict_types=1);

namespace Municipio\Wallet;

/** Fills placeholders in wallet templates. */
class WalletTemplate
{
    /**
     * Replaces placeholders in every string value of a decoded template, leaving keys untouched.
     *
     * @param array $data Decoded template data.
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder, e.g. "{{name}}".
     * @return array Data with placeholders replaced.
     */
    public static function replacePlaceholders(array $data, array $placeholders): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::replacePlaceholders($value, $placeholders);
            } elseif (is_string($value)) {
                $data[$key] = strtr($value, $placeholders);
            }
        }

        return $data;
    }
}
