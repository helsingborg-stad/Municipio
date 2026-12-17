<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V74;

use Municipio\Upgrade\HeroColorPalettes;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\GetThemeMod;
use WpService\Contracts\SetThemeMod;

/** Retires static Hero color overrides, including values saved by earlier upgrades. */
class Version74 implements VersionInterface
{
    public function __construct(private GetThemeMod&SetThemeMod $wpService, private ?\Closure $resolvePalette = null) {}

    public function upgradeToVersion(): void
    {
        $raw = $this->wpService->getThemeMod('tokens', '');
        if ($raw === '' || $raw === null) return;
        $tokens = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($tokens)) throw new \RuntimeException('Cannot migrate Hero palettes: stored design tokens are invalid.');
        $original = $tokens;
        $this->walk($tokens);
        if ($tokens !== $original && !$this->wpService->setThemeMod('tokens', json_encode($tokens, JSON_THROW_ON_ERROR))) {
            throw new \RuntimeException('Could not save Hero palette migration.');
        }
    }

    private function walk(array &$data): void
    {
        foreach ($data as $key => &$values) {
            if (!is_array($values)) continue;
            if ($key === 'hero') $this->normalize($values);
            else $this->walk($values);
        }
        unset($values);
    }

    private function normalize(array &$hero): void
    {
        foreach (['content-background-color' => 'surface', 'background-color' => 'alpha', 'control-color' => 'primary'] as $alias => $family) {
            $key = '--c-hero--color--' . $family;
            if (!isset($hero[$key]) && is_string($hero['--c-hero--' . $alias] ?? null)) {
                $hero[$key] = $hero['--c-hero--' . $alias];
            }
        }
        foreach (['alpha', 'surface', 'primary'] as $family) {
            $base = '--c-hero--color--' . $family;
            if (is_string($hero[$base] ?? null) && trim($hero[$base]) !== '') {
                $pair = $this->pair($hero[$base]);
                $hero[$base] = $pair['background'];
                $hero[$base . '-contrast'] = $pair['contrast'];
            } elseif (isset($hero[$base . '-contrast'])) {
                // No standalone text color: use this family's default contrast.
                unset($hero[$base . '-contrast']);
            }
        }
        $shadow = $hero['--c-hero--shadow-palette'] ?? $hero['--c-hero--shadow-color'] ?? null;
        if (is_string($shadow) && $shadow !== '') $hero['--c-hero--shadow-palette'] = $this->pair($shadow === 'var(--shadow-color)' ? 'alpha' : $shadow)['background'];
        foreach (['content-background-color', 'content-text-color', 'background-color', 'color-overlay', 'control-color', 'control-background-color', 'shadow-color'] as $legacy) {
            unset($hero['--c-hero--' . $legacy]);
        }
    }

    private function pair(string $color): array
    {
        $pair = $this->resolvePalette !== null ? ($this->resolvePalette)($color) : HeroColorPalettes::resolve($color);
        if ($pair === null) throw new \RuntimeException('Cannot migrate Hero color: no matching palette is available.');
        return $pair;
    }
}
