<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V73;

use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\GetThemeMod;
use WpService\Contracts\SetThemeMod;
use WpService\Contracts\RemoveThemeMod;

/** Moves Hero Customizer settings to component-local Design controls. */
class Version73 implements VersionInterface
{
    private const SETTINGS = [
        'hero_animation', 'hero_text_align', 'hero_content_align_vertical',
        'hero_content_align_horizontal', 'hero_content_bg_color', 'hero_contrast_color',
        'hero_content_apply_shadows', 'hero_content_apply_rounded_corners',
    ];

    public function __construct(private GetThemeMod&SetThemeMod&RemoveThemeMod $wpService) {}

    public function upgradeToVersion(): void
    {
        $legacy = [];
        foreach (self::SETTINGS as $name) {
            $value = $this->wpService->getThemeMod($name, null);
            if ($value !== null) {
                $legacy[$name] = $value;
            }
        }
        if ($legacy === []) {
            return;
        }
        $stored = $this->wpService->getThemeMod('tokens', '');
        $tokens = is_array($stored) ? $stored : (trim((string) $stored) === '' ? [] : json_decode((string) $stored, true));
        if (!is_array($tokens)) {
            throw new \RuntimeException('Cannot migrate Hero settings: stored design tokens are invalid.');
        }
        $original = $tokens;
        foreach ([['component'], ['component', '__general__'], ['component', '__general__', 'hero']] as $path) {
            $node = &$tokens;
            foreach ($path as $key) {
                if (isset($node[$key]) && !is_array($node[$key])) {
                    throw new \RuntimeException('Cannot migrate Hero settings: component tokens are invalid.');
                }
                $node[$key] ??= [];
                $node = &$node[$key];
            }
            unset($node);
        }
        $hero = &$tokens['component']['__general__']['hero'];
        $put = static function (string $name, string $value) use (&$hero): void {
            // Explicit Design choices always take precedence, including zero/empty values.
            if (!array_key_exists('--c-hero--' . $name, $hero)) {
                $hero['--c-hero--' . $name] = $value;
            }
        };
        foreach ([
            'hero_text_align' => ['text-alignment', ['left' => 'left', 'center' => 'center', 'right' => 'right']],
            'hero_content_align_horizontal' => ['horizontal-alignment', ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end']],
            'hero_content_align_vertical' => ['vertical-alignment', ['top' => 'flex-start', 'center' => 'center', 'bottom' => 'flex-end']],
            'hero_animation' => ['image-animation', ['' => 'none', 'animation-type-kenny' => 'ken-burns-animation 40s ease infinite']],
        ] as $setting => [$variable, $choices]) {
            $value = $legacy[$setting] ?? null;
            if (is_string($value) && array_key_exists($value, $choices)) {
                $put($variable, $choices[$value]);
            }
        }
        foreach (['hero_content_apply_shadows' => 'shadow-enabled', 'hero_content_apply_rounded_corners' => 'rounded-enabled'] as $setting => $variable) {
            if (array_key_exists($setting, $legacy)) {
                $value = filter_var($legacy[$setting], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($value !== null) {
                    $put($variable, $value ? '1' : '0');
                }
            }
        }
        $background = is_string($legacy['hero_content_bg_color'] ?? null) ? trim($legacy['hero_content_bg_color']) : '';
        if (array_key_exists('hero_content_bg_color', $legacy)) {
            $put('content-background-enabled', $background === '' ? '0' : '1');
        }
        $contrast = is_string($legacy['hero_contrast_color'] ?? null) ? trim($legacy['hero_contrast_color']) : '';
        if ($background !== '' && !array_key_exists('--c-hero--color--surface', $hero)) {
            // Preserve literal custom colors as well as semantic palette references.
            $put('color--surface', $background);
            if ($contrast === '' && preg_match('/^var\((--color--[a-z0-9-]+)\)$/', $background, $match)) {
                $contrast = 'var(' . $match[1] . '-contrast)';
            }
            $put('color--surface-contrast', $contrast !== '' ? $contrast : 'rgba(255, 255, 255, 1)');
        } elseif ($background === '' && $contrast !== '') {
            $put('color--alpha-contrast', $contrast);
        }
        unset($hero);
        if ($tokens !== $original && !$this->wpService->setThemeMod('tokens', json_encode($tokens, JSON_THROW_ON_ERROR))) {
            throw new \RuntimeException('Could not save migrated Hero settings. Legacy settings were retained.');
        }
        // Delete legacy state only after successfully storing its replacement.
        foreach (array_keys($legacy) as $setting) {
            $this->wpService->removeThemeMod($setting);
        }
    }
}
