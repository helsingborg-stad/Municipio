<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\AppMode\Settings\AppSettingsInterface;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\DoAction;
use WpService\Contracts\GetBloginfo;
use WpService\Contracts\GetPermalink;
use WpService\Contracts\GetPostType;
use WpService\Contracts\GetQueriedObjectId;
use WpService\Contracts\GetTheArchiveTitle;
use WpService\Contracts\GetThePostThumbnailUrl;
use WpService\Contracts\GetTheTitle;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\IsArchive;
use WpService\Contracts\IsPostTypeArchive;
use WpService\Contracts\IsSingular;
use WpService\Contracts\IsSsl;
use WpService\Contracts\NocacheHeaders;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * App mode renders the site without header, footer and sidebars, with an app bar on top
 * and a tab bar at the bottom. It is meant for sites shown inside a mobile app (WebView).
 *
 * Editors manage it in Settings → App (see Settings\AppSettings). It only applies inside the app,
 * so the website looks as usual for everyone else:
 *
 * - The app's WebView adds a token to its user agent ("MunicipioApp" by default, set in the
 *   settings), e.g. with react-native-webview: applicationNameForUserAgent="MunicipioApp/1.0".
 *   Requests with the token are in app mode.
 * - The app should open its start url with ?app=1. This sets a session cookie, which LiteSpeed
 *   varies its cache on. The WebView has its own cookie store, separate from the phone's browser.
 * - In a regular browser, ?app=1 is a preview for testing: the session cookie is removed when the
 *   browser is closed, or with ?app=0. The preview shows a link back to the website, and ?app=1 is
 *   removed from the address so that it is not passed on when the address is copied or shared.
 * - A page in app mode is never cached for visitors without the cookie (the app's first request),
 *   so a page cache can not serve it to the website.
 */
class AppMode implements Hookable
{
    public const QUERY_ARG = 'app';

    public const COOKIE_NAME = 'municipio_app';

    public const VIEW_PATH = __DIR__ . '/views';

    private ?bool $isActive = null;

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AddFilter&ApplyFilters&DoAction&NocacheHeaders&IsSsl&IsSingular&IsArchive&IsPostTypeArchive&GetPostType&GetPermalink&GetTheTitle&GetTheArchiveTitle&GetThePostThumbnailUrl&GetQueriedObjectId&GetBloginfo&HomeUrl $wpService,
        private EnqueueManagerInterface $enqueue,
        private AppSettingsInterface $settings,
        private array $query = [],
        private array $cookies = [],
        private string $userAgent = '',
        private string $requestUri = '/',
    ) {
    }

    /**
     * Create an instance from the current request.
     */
    public static function createFromGlobals(
        AddAction&AddFilter&ApplyFilters&DoAction&NocacheHeaders&IsSsl&IsSingular&IsArchive&IsPostTypeArchive&GetPostType&GetPermalink&GetTheTitle&GetTheArchiveTitle&GetThePostThumbnailUrl&GetQueriedObjectId&GetBloginfo&HomeUrl $wpService,
        EnqueueManagerInterface $enqueue,
        AppSettingsInterface $settings,
    ): self {
        return new self(
            $wpService,
            $enqueue,
            $settings,
            $_GET,
            $_COOKIE,
            (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            (string) ($_SERVER['REQUEST_URI'] ?? '/'),
        );
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('template_redirect', [$this, 'persistChoice'], 1);
        $this->wpService->addAction('template_redirect', [$this, 'preventCachingWithoutCookie'], 1);
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->wpService->addFilter('Municipio/AppMode/isActive', [$this, 'isActive']);
        $this->wpService->addFilter('Municipio/bodyClass', [$this, 'addBodyClass']);
        $this->wpService->addFilter('Municipio/Template/viewData', [$this, 'addViewData']);
        $this->wpService->addFilter('Municipio/Accessibility/Items', [$this, 'removePrintItem']);
        $this->wpService->addFilter('litespeed_vary_curr_cookies', [$this, 'addVaryCookie']);
        $this->wpService->addFilter('Municipio/viewPaths', [$this, 'addThemeViewPath'], 20);
        $this->wpService->addFilter('Municipio/PostsList/viewPaths', [$this, 'addPostsListViewPath']);
    }

    /**
     * Whether app mode is turned on in Settings → App.
     */
    public function isEnabled(): bool
    {
        return $this->settings->isEnabled();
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
        $token = $this->getUserAgentToken();

        return $token !== '' && stripos($this->userAgent, $token) !== false;
    }

    /**
     * The token the app's WebView adds to its user agent.
     */
    public function getUserAgentToken(): string
    {
        return trim((string) $this->wpService->applyFilters('Municipio/AppMode/userAgentToken', $this->settings->getUserAgentToken()));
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
     * A page in app mode for a request without the app mode cookie (the app's first request, by its user
     * agent or ?app=1) is cached under the same key as the website, because LiteSpeed varies on the cookie.
     * It must not be cached, or the website could be served in app mode.
     */
    public function preventCachingWithoutCookie(): void
    {
        if (!$this->isActive() || $this->hasCookie()) {
            return;
        }

        $this->wpService->doAction('litespeed_control_set_nocache', 'Municipio app mode without cookie');

        if (!headers_sent()) {
            $this->wpService->nocacheHeaders();
        }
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
     * Body classes for app mode and its appearance settings.
     *
     * @param string $bodyClass Space separated body classes.
     */
    public function addBodyClass($bodyClass): string
    {
        if (!$this->isActive()) {
            return (string) $bodyClass;
        }

        return trim(implode(' ', [
            (string) $bodyClass,
            'is-app-mode',
            'app-bar-color--' . $this->settings->getBarColor(),
            'app-tab-color--' . $this->settings->getActiveTabColor(),
            'app-tab-style--' . $this->settings->getTabStyle(),
        ]));
    }

    /**
     * View data for app mode: tabs, app bar, pages in the app, favorites and sharing.
     *
     * @param array $data View data.
     */
    public function addViewData($data): array
    {
        $data = is_array($data) ? $data : [];

        $data['isAppMode'] = $this->isActive();

        if (!$data['isAppMode']) {
            return $data;
        }

        $startUrl   = $this->settings->getStartUrl() ?: $this->wpService->homeUrl('/');
        $navigation = new AppNavigation(
            $this->settings->getTabs(),
            $this->requestUri,
            $startUrl,
            $this->getPageTitle(),
        );

        // Breadcrumbs belong to the website: the app has a back button in the app header.
        if (is_array($data['breadcrumbMenu'] ?? null)) {
            $data['breadcrumbMenu']['items'] = [];
        }

        $data['appTabMenu']    = $navigation->getTabs();
        $data['appBar']        = $navigation->getBar();
        $data['appAppearance'] = [
            'barColor'       => $this->settings->getBarColor(),
            'activeTabColor' => $this->settings->getActiveTabColor(),
            'tabStyle'       => $this->settings->getTabStyle(),
        ];

        if ($this->settings->getAppName() !== '' && $this->isCurrentPath($startUrl)) {
            $data['appBar']['title'] = $this->settings->getAppName();
        }

        $data['appConfig'] = [
            'pages'          => $this->settings->limitsPages() ? $this->getAppPages($startUrl) : null,
            // The browser script shows the preview bar only outside the app (no token, not installed).
            'userAgentToken' => $this->getUserAgentToken(),
        ];

        // Archive filters are collapsed behind a button in the app bar.
        $data['appFiltersToggle'] = $this->wpService->isPostTypeArchive();

        return $this->addFavoriteViewData($data);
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
     * In app mode, views in AppMode/views override the theme's and the posts list's views, e.g. events in
     * the posts list as list rows (post/schema/Event) instead of cards.
     *
     * The theme's Blade engine searches its view paths from the last one, so the path is added last.
     *
     * @param array $paths View paths.
     */
    public function addThemeViewPath($paths): array
    {
        $paths = is_array($paths) ? array_values($paths) : [];

        return $this->isActive() ? [...array_diff($paths, [self::VIEW_PATH]), self::VIEW_PATH] : $paths;
    }

    /**
     * Posts lists rendered on their own (block and REST) search their view paths from the first one,
     * so the path is added first.
     *
     * @param array $paths View paths.
     */
    public function addPostsListViewPath($paths): array
    {
        $paths = is_array($paths) ? array_values($paths) : [];

        return $this->isActive() ? [self::VIEW_PATH, ...array_diff($paths, [self::VIEW_PATH])] : $paths;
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

    /**
     * Pages that are part of the app, as paths for the browser script.
     * Links to other pages on the site open in the phone's browser.
     *
     * @return array{exact: string[], prefix: string[]}
     */
    public function getAppPages(string $startUrl): array
    {
        $homePath = $this->getPath($this->wpService->homeUrl('/'));
        $subPages = $this->settings->includesSubPages();
        $pages    = ['exact' => [$this->getPath($startUrl)], 'prefix' => []];

        foreach ($this->settings->getTabs() as $tab) {
            $path = $this->getPath($tab['href']);
            // A tab's pages belong to it (e.g. events below the calendar), except for the home page.
            $pages[$path === $homePath ? 'exact' : 'prefix'][] = $path;
        }

        foreach ($this->settings->getPageUrls() as $url) {
            $path = $this->getPath($url);
            $pages[$subPages && $path !== $homePath ? 'prefix' : 'exact'][] = $path;
        }

        return [
            'exact'  => array_values(array_unique($pages['exact'])),
            'prefix' => array_values(array_unique($pages['prefix'])),
        ];
    }

    /**
     * Favorites (heart on single posts, list on archives) and the share button.
     */
    private function addFavoriteViewData(array $data): array
    {
        $postTypes = (array) $this->wpService->applyFilters('Municipio/AppMode/favoritePostTypes', $this->settings->getFavoritePostTypes());

        if ($this->wpService->isSingular()) {
            $postId = $this->wpService->getQueriedObjectId();
            $item   = [
                'id'    => $this->wpService->getPostType($postId) . ':' . $postId,
                'url'   => $this->wpService->getPermalink($postId),
                'title' => html_entity_decode($this->wpService->getTheTitle($postId), ENT_QUOTES),
                'image' => $this->wpService->getThePostThumbnailUrl($postId, 'medium') ?: null,
            ];

            if ($postTypes !== [] && $this->wpService->isSingular($postTypes)) {
                $data['appFavorite'] = $item;
            }

            if ($this->settings->isShareEnabled()) {
                $data['appShare'] = ['title' => $item['title'], 'url' => $item['url']];
            }
        }

        if ($postTypes !== [] && $this->wpService->isPostTypeArchive($postTypes)) {
            $data['appFavoritesList'] = true;
        }

        return $data;
    }

    /**
     * Title of the current page, used in the app bar outside the tabs.
     */
    private function getPageTitle(): string
    {
        if ($this->wpService->isSingular()) {
            return html_entity_decode($this->wpService->getTheTitle($this->wpService->getQueriedObjectId()), ENT_QUOTES);
        }

        if ($this->wpService->isArchive()) {
            return html_entity_decode(strip_tags($this->wpService->getTheArchiveTitle()), ENT_QUOTES);
        }

        return $this->settings->getAppName() ?: (string) $this->wpService->getBloginfo('name');
    }

    private function isCurrentPath(string $url): bool
    {
        return $this->getPath($url) === $this->getPath($this->requestUri);
    }

    private function getPath(string $url): string
    {
        return rtrim((string) (parse_url($url, PHP_URL_PATH) ?? ''), '/') . '/';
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
