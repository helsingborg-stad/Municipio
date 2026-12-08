<?php

declare(strict_types=1);

namespace Municipio\Upgrade;

use Municipio\Helper\ColorSwatches;
use Municipio\Styleguide\Customize\TokenData\ColorTokenDefinitions;

/** Resolves legacy Hero colors to an existing semantic palette pair. */
class HeroColorPalettes
{
    /** @return array{background:string, contrast:string}|null */
    public static function resolve(string $value): ?array
    {
        $pairs = ColorTokenDefinitions::getPairs();
        $value = trim($value);
        foreach ($pairs as $role => $pair) {
            if ($value === $role || $value === 'var(' . $pair['background'] . ')') {
                return ['background' => 'var(' . $pair['background'] . ')', 'contrast' => 'var(' . $pair['contrast'] . ')'];
            }
        }
        // Preserve exact matches to neutral palettes (surface/background) too;
        // the general nearest-color helper intentionally considers brand roles only.
        foreach ($pairs as $pair) {
            $candidate = ColorSwatches::getTokenColor($pair['background'], ColorTokenDefinitions::getDefault($pair['background']) ?? '');
            if ($candidate !== '' && self::normalize($candidate) === self::normalize($value)) {
                return ['background' => 'var(' . $pair['background'] . ')', 'contrast' => 'var(' . $pair['contrast'] . ')'];
            }
        }
        $role = ColorSwatches::getClosestColorPairRole($value);
        if ($role !== null && isset($pairs[$role])) {
            return ['background' => 'var(' . $pairs[$role]['background'] . ')', 'contrast' => 'var(' . $pairs[$role]['contrast'] . ')'];
        }
        return null;
    }

    private static function normalize(string $color): string
    {
        $color = strtolower(preg_replace('/\s+/', '', trim($color)) ?? '');
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $color, $match)) {
            return '#' . $match[1] . $match[1] . $match[2] . $match[2] . $match[3] . $match[3];
        }
        if (preg_match('/^rgba?\((\d+),(\d+),(\d+)(?:,1(?:\.0+)?)?\)$/', $color, $match)) {
            return sprintf('#%02x%02x%02x', (int) $match[1], (int) $match[2], (int) $match[3]);
        }
        return $color;
    }

}
