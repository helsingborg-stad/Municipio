<?php

declare(strict_types=1);

namespace Municipio\Wallet;

/** Resolves paths of wallet files that must stay inside a configured directory. */
class WalletPath
{
    /**
     * Resolves a path relative to a directory. Symbolic links are followed, so a link that points outside the directory is rejected.
     *
     * @param string $directory Base directory.
     * @param string $relativePath Path relative to the base directory.
     * @return string The absolute path of an existing file or directory inside the base directory, or an empty string.
     */
    public static function resolveWithinDirectory(string $directory, string $relativePath): string
    {
        if ($directory === '' || $relativePath === '' || str_contains($relativePath, "\0")) {
            return '';
        }

        $realDirectory = realpath($directory);
        $realPath = realpath($directory . '/' . ltrim($relativePath, '/'));
        if ($realDirectory === false || $realPath === false) {
            return '';
        }

        return str_starts_with($realPath . '/', rtrim($realDirectory, '/') . '/') ? $realPath : '';
    }
}
