<?php

declare(strict_types=1);

namespace Municipio\Integrations\Component;

use Municipio\HooksRegistrar\Hookable;
use WpService\WpService;

/**
 * Applies the global icon settings to Component Library icon instances.
 */
class IconCustomizer implements Hookable
{
    private const VARIANTS = ['outlined', 'rounded', 'sharp'];
    private const WEIGHTS = [200, 400, 600];

    /**
     * Resolved settings per blog id. Icons are rendered many times per
     * request, so the theme mods are only read once per blog.
     *
     * @var array<int, array{variant: string, weight: int}>
     */
    private array $settingsCache = [];

    public function __construct(private WpService $wpService)
    {
    }

    public function addHooks(): void
    {
        $this->wpService->addFilter(
            'ComponentLibrary/Component/Icon/Data',
            [$this, 'applyIconSettings'],
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function applyIconSettings(array $data): array
    {
        $settings = $this->getSettings();

        $data['variant'] = $settings['variant'];
        $data['weight'] = $settings['weight'];

        return $data;
    }

    /**
     * @return array{variant: string, weight: int}
     */
    private function getSettings(): array
    {
        $blogId = $this->wpService->getCurrentBlogId();

        if (isset($this->settingsCache[$blogId])) {
            return $this->settingsCache[$blogId];
        }

        $variant = $this->wpService->getThemeMod('icon_style');
        $weight = $this->wpService->getThemeMod('icon_weight');

        return $this->settingsCache[$blogId] = [
            'variant' => is_string($variant) && in_array($variant, self::VARIANTS, true) ? $variant : 'outlined',
            'weight'  => in_array((int) $weight, self::WEIGHTS, true) ? (int) $weight : 400,
        ];
    }
}
