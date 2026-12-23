<?php

namespace MunicipioStyleGuide\Components\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class UnusedTokensTest extends TestCase
{
    private const SHADOW_REQUIRED_TOKENS = ['shadow-amount', 'shadow-color'];
    private const TOKEN_EXCEPTIONS = self::SHADOW_REQUIRED_TOKENS;

    #[TestDox('component "$component" utilizes all tokens declared in component.json')]
    #[\PHPUnit\Framework\Attributes\DataProvider('componentFilesProvider')]
    public function testComponentUtilizeAllTokens(string $component, string $tokenFile, string $componentDir): void
    {
        $tokens = self::extractTokensFromTokenFile($tokenFile);
        $settingsTokenReferences = self::extractComponentSettingsTokenReferences($tokenFile);
        $scssContents = self::readAllScssFiles($componentDir);

        self::assertShadowDependenciesAreDeclared($tokens, $scssContents, $component);
        $unusedTokens = self::findUnusedTokens($tokens, $scssContents, self::TOKEN_EXCEPTIONS, $settingsTokenReferences);

        $errorMessage = sprintf("Component '%s' has declared but unused tokens in %s:%s- %s", $component, $componentDir, PHP_EOL, implode(PHP_EOL . '- ', $unusedTokens));
        $this->assertEmpty($unusedTokens, $errorMessage);
    }

    private static function componentHasScssFiles(string $componentDir): bool
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($componentDir, \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'scss') {
                return true;
            }
        }

        return false;
    }

    private static function readAllScssFiles(string $componentDir): string
    {
        $contents = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($componentDir, \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'scss') {
                $contents[] = (string) file_get_contents($file->getPathname());
            }
        }

        return implode("\n", $contents);
    }

    private static function assertShadowDependenciesAreDeclared(
        array $tokens,
        string $scssContents,
        string $component,
    ): void {
        // Only the calculated shadow helper depends on both foundation tokens.
        // Local palette shadows can also use names such as --shadow-enabled.
        $positional = '/tokens\\.getCalculatedValue\\s*\\([^,]+,\\s*[\'\"]shadow[\'\"]/m';
        $named = '/tokens\\.getCalculatedValue\\s*\\([^)]*\\$token\\s*:\\s*[\'\"]shadow[\'\"]/m';
        if (preg_match($positional, $scssContents) !== 1 && preg_match($named, $scssContents) !== 1) {
            return;
        }

        $missingTokens = array_values(array_diff(self::SHADOW_REQUIRED_TOKENS, $tokens));

        self::assertEmpty(
            $missingTokens,
            sprintf(
                "Component '%s' is missing required shadow tokens: %s",
                $component,
                implode(', ', $missingTokens),
            ),
        );
    }

    private static function findUnusedTokens(
        array $tokens,
        string $scssContents,
        array $excludedTokens,
        array $componentSettingsTokenReferences,
    ): array
    {
        $unusedTokens = [];

        foreach ($tokens as $token) {
            if (in_array($token, $excludedTokens, true) || in_array($token, $componentSettingsTokenReferences, true)) {
                continue;
            }

            if (!self::styleFileUsesToken($scssContents, $token)) {
                $unusedTokens[] = $token;
            }
        }

        return $unusedTokens;
    }

    private static function styleFileUsesToken(string $scssContents, string $token): bool
    {
        $escapedToken = preg_quote($token, '/');
        $positionalPattern = '/tokens\.\w+\s*\([^,]+,\s*[\'\"]' . $escapedToken . '[\'\"]/m';
        $namedPattern = '/tokens\.\w+\s*\([^)]*\$token\s*:\s*[\'\"]' . $escapedToken . '[\'\"]/m';
        $componentVariablePattern = '/--(?:#\{\$_\}|[\w-]+)--' . $escapedToken . '(?:\b|--)/m';
        $globalVariablePattern = '/var\(\s*--' . $escapedToken . '\s*(?:,|\))/m';

        return preg_match($positionalPattern, $scssContents) === 1
            || preg_match($namedPattern, $scssContents) === 1
            || preg_match($componentVariablePattern, $scssContents) === 1
            || preg_match($globalVariablePattern, $scssContents) === 1;
    }

    private static function extractTokensFromTokenFile(string $tokenFile): array
    {
        $content = (string) file_get_contents($tokenFile);
        $data = json_decode($content, true);

        if (!is_array($data)) {
            return [];
        }

        return $data['tokens'] ?? [];
    }

    private static function extractComponentSettingsTokenReferences(string $tokenFile): array
    {
        $content = (string) file_get_contents($tokenFile);
        $data = json_decode($content, true);

        if (!is_array($data) || !isset($data['componentSettings']) || !is_array($data['componentSettings'])) {
            return [];
        }

        $references = [];

        foreach ($data['componentSettings'] as $category) {
            if (!is_array($category) || !isset($category['settings']) || !is_array($category['settings'])) {
                continue;
            }

            foreach ($category['settings'] as $setting) {
                if (is_array($setting) && is_string($setting['token'] ?? null)) {
                    $references[] = $setting['token'];
                }
            }
        }

        return array_values(array_unique($references));
    }

    public static function componentFilesProvider(): \Generator
    {
        $componentsDir = __DIR__ . '/../';
        $componentExceptions = ['Tests']; // Exclude test directory itself
        $components = array_filter(scandir($componentsDir), function ($item) use ($componentsDir, $componentExceptions) {
            return is_dir($componentsDir . $item) && !in_array($item, ['.', '..', ...$componentExceptions], true);
        });

        foreach ($components as $component) {
            $tokenFile = $componentsDir . $component . '/component.json';
            $componentDir = $componentsDir . $component;

            if (!file_exists($tokenFile)) {
                continue;
            }

            if (!self::componentHasScssFiles($componentDir)) {
                continue;
            }

            yield $component => [$component, $tokenFile, $componentDir];
        }
    }
}
