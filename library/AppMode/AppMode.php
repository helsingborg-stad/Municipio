<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\GetPermalink;
use WpService\Contracts\GetPostType;
use WpService\Contracts\GetQueriedObjectId;
use WpService\Contracts\GetThePostThumbnailUrl;
use WpService\Contracts\GetTheTitle;
use WpService\Contracts\HasNavMenu;
use WpService\Contracts\IsPostTypeArchive;
use WpService\Contracts\IsSingular;
use WpService\Contracts\IsSsl;
use WpService\Contracts\RegisterNavMenus;
use WpService\Contracts\__;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * App mode renders the site without header, footer and sidebars, with an app bar on top
 * and a tab bar at the bottom. It is meant for sites shown inside a mobile app (WebView).
 *
 * App mode is available when a menu is assigned to the "App tab bar" menu location, and only
 * applies inside the app, so the website looks as usual for everyone else:
 *
 * - The app's WebView adds a token to its user agent ("MunicipioApp" by default, filter
 *   Municipio/AppMode/userAgentToken), e.g. with react-native-webview:
 *   applicationNameForUserAgent="MunicipioApp/1.0". Requests with the token are in app mode.
 * - The app should open its start url with ?app=1. This sets a session cookie, which LiteSpeed
 *   varies its cache on. The WebView has its own cookie store, separate from the phone's browser.
 * - In a regular browser, ?app=1 is a preview for testing: the session cookie is removed when the
 *   browser is closed, or with ?app=0.
 */
class AppMode implements Hookable
{
    public const QUERY_ARG = 'app';

    public const COOKIE_NAME = 'municipio_app';

    public const DEFAULT_USER_AGENT_TOKEN = 'MunicipioApp';

    public const MENU_LOCATION = 'app-tab-menu';

    private ?bool $isActive = null;

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AddFilter&ApplyFilters&HasNavMenu&RegisterNavMenus&IsSsl&IsSingular&IsPostTypeArchive&GetPostType&GetPermalink&GetTheTitle&GetThePostThumbnailUrl&GetQueriedObjectId&__ $wpService,
        private EnqueueManagerInterface $enqueue,
        private array $query = [],
        private array $cookies = [],
        private string $userAgent = '',
    ) {
    }

    /**
     * Create an instance from the current request.
     */
    public static function createFromGlobals(
        AddAction&AddFilter&ApplyFilters&HasNavMenu&RegisterNavMenus&IsSsl&IsSingular&IsPostTypeArchive&GetPostType&GetPermalink&GetTheTitle&GetThePostThumbnailUrl&GetQueriedObjectId&__ $wpService,
        EnqueueManagerInterface $enqueue
    ): self {
        return new self($wpService, $enqueue, $_GET, $_COOKIE, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('after_setup_theme', [$this, 'registerMenuLocation']);
        $this->wpService->addAction('template_redirect', [$this, 'persistChoice'], 1);
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->wpService->addFilter('Municipio/AppMode/isActive', [$this, 'isActive']);
        $this->wpService->addFilter('Municipio/bodyClass', [$this, 'addBodyClass']);
        $this->wpService->addFilter('Municipio/Template/viewData', [$this, 'addFavoriteViewData']);
        $this->wpService->addFilter('Municipio/Accessibility/Items', [$this, 'removePrintItem']);
        $this->wpService->addFilter('litespeed_vary_curr_cookies', [$this, 'addVaryCookie']);
    }

    /**
     * Register the tab bar menu location.
     */
    public function registerMenuLocation(): void
    {
        $this->wpService->registerNavMenus([
            self::MENU_LOCATION => $this->wpService->__('App tab bar', 'municipio'),
        ]);
    }

    /**
     * Whether app mode is available on this site.
     */
    public function isEnabled(): bool
    {
        return $this->wpService->hasNavMenu(self::MENU_LOCATION);
    }

    /**
     * Whether the current request should be rendered in app mode.
     */
    public function isActive(): bool
    {
        if ($this->isActive !== null) {
            return $this->isActive;
        }

        if (!$this->isEnabled()) {
            return $this->isActive = false;
        }

        $requested = $this->getRequestedChoice();

        if ($requested !== null) {
            return $this->isActive = $requested;
        }

        return $this->isActive = $this->isAppUserAgent() || $this->hasCookie();
    }

    /**
     * Whether the request comes from the app (its WebView adds a token to the user agent).
     */
    public function isAppUserAgent(): bool
    {
        $token = trim((string) $this->wpService->applyFilters('Municipio/AppMode/userAgentToken', self::DEFAULT_USER_AGENT_TOKEN));

        return $token !== '' && stripos($this->userAgent, $token) !== false;
    }

    /**
     * Remember app mode in a session cookie, so that it follows the visitor between pages until the
     * browser (or app) is closed. Set by ?app=1 or the app's user agent, removed by ?app=0.
     */
    public function persistChoice(): void
    {
        if (!$this->isEnabled() || headers_sent()) {
            return;
        }

        $requested = $this->getRequestedChoice();
        $enable    = $requested ?? ($this->isAppUserAgent() ? true : null);

        if ($enable === null || $enable === $this->hasCookie()) {
            return;
        }

        setcookie(self::COOKIE_NAME, $enable ? '1' : '', [
            'expires'  => $enable ? 0 : time() - 3600,
            'path'     => COOKIEPATH ?: '/',
            'domain'   => COOKIE_DOMAIN ?: '',
            'secure'   => $this->wpService->isSsl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Enqueue app mode assets.
     */
    public function enqueueAssets(): void
    {
        if (!$this->isActive()) {
            return;
        }

        $this->enqueue->add('js/app-mode.js');
        $this->enqueue->add('css/app-mode.css');
    }

    /**
     * Add a body class when app mode is active.
     *
     * @param string $bodyClass Space separated body classes.
     */
    public function addBodyClass($bodyClass): string
    {
        return $this->isActive() ? trim($bodyClass . ' is-app-mode') : (string) $bodyClass;
    }

    /**
     * Add favorite data for posts that can be saved as favorites in the app.
     *
     * - appFavorite: the current post, on single pages of favorite post types.
     * - appFavoritesList: true on archives of favorite post types, to show the saved favorites.
     *
     * @param array $data View data.
     */
    public function addFavoriteViewData($data): array
    {
        $data = is_array($data) ? $data : [];

        if (!$this->isActive()) {
            return $data;
        }

        $postTypes = (array) $this->wpService->applyFilters('Municipio/AppMode/favoritePostTypes', ['event']);

        if ($postTypes !== [] && $this->wpService->isSingular($postTypes)) {
            $postId              = $this->wpService->getQueriedObjectId();
            $data['appFavorite'] = [
                'id'    => $this->wpService->getPostType($postId) . ':' . $postId,
                'url'   => $this->wpService->getPermalink($postId),
                'title' => html_entity_decode($this->wpService->getTheTitle($postId), ENT_QUOTES),
                'image' => $this->wpService->getThePostThumbnailUrl($postId, 'medium') ?: null,
            ];
        }

        if ($postTypes !== [] && $this->wpService->isPostTypeArchive($postTypes)) {
            $data['appFavoritesList'] = true;
        }

        // Archive filters are collapsed behind a button in the app bar.
        $data['appFiltersToggle'] = $this->wpService->isPostTypeArchive();

        return $data;
    }

    /**
     * Remove the print button: printing is not something you do in an app.
     *
     * @param array $items Accessibility menu items.
     */
    public function removePrintItem($items): array
    {
        $items = is_array($items) ? $items : [];

        if ($this->isActive()) {
            unset($items['print']);
        }

        return $items;
    }

    /**
     * Make LiteSpeed cache app mode and regular pages separately.
     *
     * @param array $cookies Vary cookies.
     */
    public function addVaryCookie($cookies): array
    {
        $cookies = is_array($cookies) ? $cookies : [];

        if ($this->isEnabled()) {
            $cookies[] = self::COOKIE_NAME;
        }

        return $cookies;
    }

    private function hasCookie(): bool
    {
        return ($this->cookies[self::COOKIE_NAME] ?? '') === '1';
    }

    /**
     * The choice in the query string: true for ?app=1, false for ?app=0, null when not set.
     */
    private function getRequestedChoice(): ?bool
    {
        $value = $this->query[self::QUERY_ARG] ?? null;

        return match (is_string($value) ? $value : null) {
            '1'     => true,
            '0'     => false,
            default => null,
        };
    }
}
