<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\AppMode\Settings\AppSettingsInterface;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\AddQueryArg;
use WpService\Contracts\RemoveQueryArg;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\GetBloginfo;
use WpService\Contracts\GetPermalink;
use WpService\Contracts\GetQueriedObjectId;
use WpService\Contracts\GetTheArchiveTitle;
use WpService\Contracts\GetTheTitle;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\IsArchive;
use WpService\Contracts\IsPostTypeArchive;
use WpService\Contracts\IsSingular;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * App mode renders the site without header, footer and sidebars, with an app bar on top
 * and a tab bar at the bottom. It is meant for sites shown inside a mobile app (WebView).
 *
 * The manifest and native app open URLs with ?app=1. The query string selects the view
 * and gives LiteSpeed a distinct cache key without relying on cookies or user agents.

 */
class AppMode implements Hookable
{
    public const QUERY_ARG = 'app';

    private ?bool $isActive = null;

    private bool $resolvingAppPermalink = false;

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AddFilter&AddQueryArg&RemoveQueryArg&ApplyFilters&IsSingular&IsArchive&IsPostTypeArchive&GetPermalink&GetTheTitle&GetTheArchiveTitle&GetQueriedObjectId&GetBloginfo&HomeUrl $wpService,
        private EnqueueManagerInterface $enqueue,
        private AppSettingsInterface $settings,
        private array $query = [],
        private string $requestUri = '/',
    ) {
    }

    /**
     * Create an instance from the current request.
     */
    public static function createFromGlobals(
        AddAction&AddFilter&AddQueryArg&RemoveQueryArg&ApplyFilters&IsSingular&IsArchive&IsPostTypeArchive&GetPermalink&GetTheTitle&GetTheArchiveTitle&GetQueriedObjectId&GetBloginfo&HomeUrl $wpService,
        EnqueueManagerInterface $enqueue,
        AppSettingsInterface $settings,
    ): self {
        return new self(
            $wpService,
            $enqueue,
            $settings,
            $_GET,
            (string) ($_SERVER['REQUEST_URI'] ?? '/'),
        );
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->wpService->addFilter('Municipio/AppMode/isActive', [$this, 'isActive']);
        $this->wpService->addFilter('Municipio/bodyClass', [$this, 'addBodyClass']);
        $this->wpService->addFilter('Municipio/Template/viewData', [$this, 'addViewData']);
        $this->wpService->addFilter('Modularity/Display/viewData', [$this, 'addViewMode']);
        $this->wpService->addFilter('Municipio/Accessibility/Items', [$this, 'removePrintItem']);
        $this->wpService->addFilter('Municipio/Partials/Navigation/HelperNavBeforeContent', [$this, 'hideHelperNavigation']);
        $this->wpService->addAction('template_redirect', [$this, 'addPermalinkFilters']);
    }

    /**
     * Add the app query argument to permalinks once the request is routed. Not earlier: plugins build
     * rewrite slugs from page permalinks while registering post types (e.g. wp-page-for-post-type), and
     * ?app=1 in a slug breaks the permalinks of every post of that type.
     */
    public function addPermalinkFilters(): void
    {
        foreach (['post_link', 'page_link', 'post_type_link'] as $hook) {
            $this->wpService->addFilter($hook, [$this, 'addAppToPermalink']);
        }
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
        return $this->isActive ??= $this->isEnabled() && ($this->query[self::QUERY_ARG] ?? null) === '1';
    }

    /**
     * The token the app's WebView adds to its user agent.
     */
    public function getUserAgentToken(): string
    {
        return trim((string) $this->wpService->applyFilters('Municipio/AppMode/userAgentToken', $this->settings->getUserAgentToken()));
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
     * View data for app mode: tabs, app bar, pages in the app and sharing.
     *
     * @param array $data View data.
     */
    public function addViewData($data): array
    {
        $data = $this->addViewMode($data);

        // Retain the boolean for integrations that already consume it.
        $data['isAppMode'] = $data['viewMode'](ViewMode::App);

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

        $data['appTabMenu'] = array_map(function (array $tab): array {
            $tab['href'] = $this->addAppToPermalink($tab['href']);
            return $tab;
        }, $navigation->getTabs());
        $data['appBar'] = $navigation->getBar();
        if (!empty($data['appBar']['backUrl'])) {
            $data['appBar']['backUrl'] = $this->addAppToPermalink($data['appBar']['backUrl']);
        }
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
        ];

        // Archive filters are collapsed behind a button in the app bar.
        $data['appFiltersToggle'] = $this->wpService->isPostTypeArchive();

        // The archive title is shown in the app bar, which is then the page's heading (level 1).
        if (!empty($data['archiveTitle'])) {
            $data['archiveTitle']          = '';
            $data['appBar']['titleHeadingLevel'] = 1;
        }

        return $this->addShareViewData($data);
    }

    /** Add the current view mode to independently rendered module views as well. */
    public function addViewMode($data): array
    {
        $data = is_array($data) ? $data : [];
        $data['viewMode'] = $this->isActive() ? ViewMode::App : ViewMode::Default;

        return $data;
    }

    /** Add the app query argument to app-page permalinks while rendering the app. */
    public function addAppToPermalink(string $url): string
    {
        // ACF may itself resolve permalinks while reading the settings used below.
        if ($this->resolvingAppPermalink) {
            return $url;
        }

        $this->resolvingAppPermalink = true;
        try {
            if (!$this->isActive()) {
                return $url;
            }

            $home = $this->wpService->homeUrl('/');
            $host = parse_url($url, PHP_URL_HOST);
            if ($host !== null && strcasecmp((string) $host, (string) parse_url($home, PHP_URL_HOST)) !== 0) {
                return $url;
            }
            $scheme = parse_url($url, PHP_URL_SCHEME);
            if ($scheme !== null && !in_array(strtolower($scheme), ['http', 'https'], true)) {
                return $url;
            }

            if (!$this->settings->limitsPages()) {
                return $this->wpService->addQueryArg(self::QUERY_ARG, '1', $url);
            }

            $pages = $this->getAppPages($this->settings->getStartUrl() ?: $home);
            $path = $this->getPath($url);
            $matches = in_array($path, $pages['exact'], true);
            foreach ($pages['prefix'] as $prefix) {
                $matches = $matches || str_starts_with($path, $prefix);
            }

            return $matches ? $this->wpService->addQueryArg(self::QUERY_ARG, '1', $url) : $url;
        } finally {
            $this->resolvingAppPermalink = false;
        }
    }

    /**
     * No helper navigation (breadcrumbs, accessibility items) above the content: the app has a back button in
     * the app header.
     *
     * @param bool $show Whether the helper navigation is shown.
     */
    public function hideHelperNavigation($show): bool
    {
        return $this->isActive() ? false : (bool) $show;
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
     * The share button on single posts.
     */
    private function addShareViewData(array $data): array
    {
        if ($this->settings->isShareEnabled() && $this->wpService->isSingular()) {
            $postId           = $this->wpService->getQueriedObjectId();
            $data['appShare'] = [
                'title' => html_entity_decode($this->wpService->getTheTitle($postId), ENT_QUOTES),
                'url'   => $this->wpService->removeQueryArg(self::QUERY_ARG, $this->wpService->getPermalink($postId)),
            ];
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

}
