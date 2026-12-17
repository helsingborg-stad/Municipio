<?php

declare(strict_types=1);

namespace Municipio\Upgrade;

use PHPUnit\Framework\TestCase;

class HeroColorPalettesTest extends TestCase
{
    public function testSemanticPaletteReferencesStayPaired(): void
    {
        self::assertSame([
            'background' => 'var(--color--primary)',
            'contrast' => 'var(--color--primary-contrast)',
        ], HeroColorPalettes::resolve('var(--color--primary)'));
    }

    public function testExactNeutralColorsResolveToSurfacePaletteInsteadOfANearbyBrandColor(): void
    {
        foreach (['#ffffff', '#FFF', 'rgba(255, 255, 255, 1)'] as $color) {
            self::assertSame([
                'background' => 'var(--color--surface)',
                'contrast' => 'var(--color--surface-contrast)',
            ], HeroColorPalettes::resolve($color));
        }
    }

    public function testUnknownLiteralColorsBecomePaletteReferences(): void
    {
        $pair = HeroColorPalettes::resolve('#123456');
        self::assertNotNull($pair);
        self::assertMatchesRegularExpression('/^var\(--color--[a-z0-9-]+\)$/', $pair['background']);
        self::assertSame(substr($pair['background'], 0, -1) . '-contrast)', $pair['contrast']);
    }

    public function testInvalidColorsAreNotCarriedIntoDesignValues(): void
    {
        self::assertNull(HeroColorPalettes::resolve('not-a-color'));
    }
}
