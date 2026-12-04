<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\AppMode\Settings\AppSettingsInterface;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddQueryArg;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\EscAttr;
use WpService\Contracts\EscUrl;
use WpService\Contracts\GetBloginfo;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetThemeMod;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\RegisterRestRoute;
use WpService\Contracts\RestUrl;
use WpService\Contracts\WpGetAttachmentImageSrc;
use WpService\Contracts\WpJsonEncode;

/**
 * Makes the app installable on the phone's home screen (web app / PWA), when turned on in Settings → App:
 *
 * - A web app manifest (REST: /wp-json/municipio/v1/app-manifest) that opens the start page in app mode.
 * - Manifest and home screen tags in the head of every page, so the app can be installed from the website.
 *   Only on phones and tablets: on a computer the app is not offered for install, and an app added there
 *   (e.g. Add to Dock in Safari) opens the website.
 * - An installed app that opens a page outside app mode (iOS opens the page it was added from) is sent to
 *   the same page with ?app=1, so it always runs in app mode.
 */
class AppManifest implements Hookable
{
    public const REST_NAMESPACE = 'municipio/v1';

    public const REST_ROUTE = '/app-manifest';

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&ApplyFilters&RegisterRestRoute&RestUrl&HomeUrl&AddQueryArg&GetBloginfo&GetOption&GetThemeMod&WpGetAttachmentImageSrc&EscUrl&EscAttr&WpJsonEncode $wpService,
        private AppSettingsInterface $settings,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('rest_api_init', [$this, 'registerRoute']);
        $this->wpService->addAction('wp_head', [$this, 'printHeadTags'], 2);
    }

    /**
     * Whether the app can be installed.
     */
    public function isEnabled(): bool
    {
        return $this->settings->isEnabled() && $this->settings->isInstallable();
    }

    /**
     * Register the manifest route.
     */
    public function registerRoute(): void
    {
        $this->wpService->registerRestRoute(self::REST_NAMESPACE, self::REST_ROUTE, [
            'methods'             => 'GET',
            'callback'            => [$this, 'respond'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * The manifest as a REST response.
     */
    public function respond(): \WP_REST_Response
    {
        if (!$this->isEnabled()) {
            return new \WP_REST_Response(['message' => 'The app is not installable.'], 404);
        }

        $response = new \WP_REST_Response($this->getManifest(), 200);
        $response->header('Content-Type', 'application/manifest+json; charset=utf-8');
        $response->header('Cache-Control', 'public, max-age=3600');

        return $response;
    }

    /**
     * The web app manifest.
     */
    public function getManifest(): array
    {
        $name     = $this->getName();
        $homePath = (string) (parse_url($this->wpService->homeUrl('/'), PHP_URL_PATH) ?: '/');
        $color    = $this->getBarColor();

        return (array) $this->wpService->applyFilters('Municipio/AppMode/manifest', [
            'id'               => $homePath,
            'name'             => $name,
            'short_name'       => mb_substr($name, 0, 12),
            'lang'             => (string) $this->wpService->getBloginfo('language'),
            'start_url'        => $this->getStartUrl(),
            'scope'            => $homePath,
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'theme_color'      => $color,
            'background_color' => $color,
            'icons'            => $this->getIcons(),
        ]);
    }

    /**
     * Manifest, home screen and redirect tags for the head.
     */
    public function printHeadTags(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $manifestUrl = $this->wpService->restUrl(self::REST_NAMESPACE . self::REST_ROUTE);
        // WordPress prints the site icon as apple-touch-icon; only a separate app icon needs its own tag.
        $appleIcon   = $this->settings->getIconId() > 0 ? ($this->getIcon(180)['url'] ?? '') : '';
        $isAppMode   = (bool) $this->wpService->applyFilters('Municipio/AppMode/isActive', false);

        echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
        echo '<meta name="apple-mobile-web-app-title" content="' . $this->wpService->escAttr($this->getName()) . '">' . "\n";
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . "\n";

        if ($appleIcon !== '') {
            echo '<link rel="apple-touch-icon" href="' . $this->wpService->escUrl($appleIcon) . '">' . "\n";
        }

        if ($isAppMode) {
            echo '<meta name="theme-color" content="' . $this->wpService->escAttr($this->getBarColor()) . '">' . "\n";
        }

        // Phones and tablets only (iPadOS reports itself as a Mac with touch). The manifest link makes the app
        // installable. An installed app opened without app mode (iOS opens the page it was added from, which may
        // even have ?app=0) always runs in app mode, so it continues on the same page with ?app=1.
        $redirect = $isAppMode ? '' : 'var s=window.matchMedia&&window.matchMedia("(display-mode: standalone)").matches||navigator.standalone===true;'
            . 'if(s){var u=new URL(location.href);u.searchParams.set("' . AppMode::QUERY_ARG . '","1");location.replace(u.toString());}';

        echo '<script>(function(){var m=/Android|iPhone|iPad|iPod|Mobi/i.test(navigator.userAgent)||navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1;'
            . 'if(!m){return;}var l=document.createElement("link");l.rel="manifest";l.href=' . $this->wpService->wpJsonEncode($manifestUrl) . ';'
            . 'document.head.appendChild(l);' . $redirect . '})();</script>' . "\n";
    }

    /**
     * Start page in app mode, relative to the site so it stays within the scope.
     */
    private function getStartUrl(): string
    {
        $startUrl = $this->settings->getStartUrl() ?: $this->wpService->homeUrl('/');
        $path     = (string) (parse_url($startUrl, PHP_URL_PATH) ?: '/');

        return $this->wpService->addQueryArg(AppMode::QUERY_ARG, '1', $path);
    }

    private function getName(): string
    {
        return $this->settings->getAppName() ?: (string) $this->wpService->getBloginfo('name');
    }

    /**
     * Hex colour of the app bar (primary or secondary colour from the customizer).
     */
    private function getBarColor(): string
    {
        $palette = $this->wpService->getThemeMod('color_palette_' . $this->settings->getBarColor());
        $color   = is_array($palette) ? (string) ($palette['base'] ?? '') : '';

        return preg_match('/^#[0-9a-f]{3,8}$/i', $color) ? $color : '#ffffff';
    }

    /**
     * Manifest icons with their real sizes: the app icon in 192 and 512 px, or the site icon.
     * Icons smaller than 192 px are left out (installers ignore them).
     */
    private function getIcons(): array
    {
        $icons = [];

        foreach ([192, 512] as $size) {
            $image = $this->getIcon($size);
            if ($image === null || min($image['width'], $image['height']) < 192) {
                continue;
            }

            $sizes = "{$image['width']}x{$image['height']}";

            // The same image in several sizes (no smaller copy generated): one icon with all sizes.
            $icons[$image['url']] = [
                'src'     => $image['url'],
                'sizes'   => isset($icons[$image['url']]) ? $icons[$image['url']]['sizes'] . ' ' . $sizes : $sizes,
                'type'    => 'image/png',
                'purpose' => 'any',
            ];
        }

        return array_values($icons);
    }

    /**
     * The app icon, or the site icon, at about the given size.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    private function getIcon(int $size): ?array
    {
        foreach ([$this->settings->getIconId(), (int) $this->wpService->getOption('site_icon', 0)] as $attachmentId) {
            if ($attachmentId <= 0) {
                continue;
            }

            $image = $this->wpService->wpGetAttachmentImageSrc($attachmentId, [$size, $size]);
            if (is_array($image) && !empty($image[0])) {
                return ['url' => (string) $image[0], 'width' => (int) $image[1], 'height' => (int) $image[2]];
            }
        }

        return null;
    }
}
